<?php

namespace App\Services\Export;

use App\Enums\FieldType;
use App\Filament\Resources\Records\RecordResource;
use App\Models\Photo;
use App\Models\ProjectFormVersion;
use App\Models\Record;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Forms\ConditionEvaluator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Options as CsvOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Options as XlsxOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Exporta registos para Excel, CSV ou GeoJSON.
 *
 * - Colunas base (projeto, código, técnico, datas, GPS, fotografias) + uma coluna por
 *   pergunta, pela ordem do formulário. Vários projetos ou várias versões do formulário:
 *   união das perguntas (uma pergunta = uma coluna, identificada pela chave interna).
 * - Vários projetos: inclui project_id e project_name (ponto 22).
 * - Escrita em streaming (OpenSpout) e leitura por blocos: aguenta centenas de milhares de linhas.
 */
class RecordsExporter
{
    private const CHUNK = 1000;

    public function __construct(private ConditionEvaluator $conditions) {}

    /** @return array{path: string, name: string, count: int} ficheiro temporário pronto a descarregar */
    public function export(ExportRequest $req, ?User $by = null): array
    {
        @set_time_limit(0);

        $fields = $this->fields($req);
        $path = tempnam(sys_get_temp_dir(), 'gtx');

        $count = match ($req->format) {
            'xlsx' => $this->xlsx($req, $fields, $path),
            'csv' => $this->csv($req, $fields, $path),
            'geojson' => $this->geojson($req, $fields, $path),
        };

        foreach ($req->projects as $project) {
            AuditLogger::log('project.exported', $project, changes: [
                'format' => $req->format,
                'projects' => $req->projects->count(),
                'records' => $count,
                'from' => $req->from?->toDateString(),
                'until' => $req->until?->toDateString(),
            ], user: $by);
        }

        return ['path' => $path, 'name' => $req->fileName(), 'count' => $count];
    }

    // ================================================================== colunas

    /**
     * Perguntas de todos os projetos/versões, pela ordem da versão mais recente.
     *
     * @return array<string, array{key: string, label: string, section: string, def: array}>
     */
    public function fields(ExportRequest $req): array
    {
        $out = [];
        foreach ($req->projects as $project) {
            $versions = ProjectFormVersion::where('project_id', $project->id)->orderByDesc('version')->get();
            foreach ($versions as $version) {
                foreach ($version->schema['sections'] ?? [] as $section) {
                    foreach ($section['fields'] ?? [] as $f) {
                        $type = FieldType::tryFrom($f['type'] ?? '');
                        if (! $type || $type->storedOutsideFormData() || isset($out[$f['key']])) {
                            continue;
                        }
                        $out[$f['key']] = ['key' => $f['key'], 'label' => $f['label'], 'section' => $section['label'], 'def' => $f];
                    }
                }
            }
        }

        // Etiquetas repetidas ("Nome", "Estado" em secções diferentes): acrescenta a secção.
        $counts = array_count_values(array_column($out, 'label'));
        foreach ($out as &$f) {
            if ($counts[$f['label']] > 1) {
                $f['label'] .= ' ('.$f['section'].')';
            }
        }

        return $out;
    }

    /** @return list<string> */
    private function header(ExportRequest $req, array $fields, bool $withPhotoLinks = false): array
    {
        $base = $req->labels
            ? ['Código', 'Técnico', 'Data da recolha', 'Data de sincronização', 'Estado', 'Latitude', 'Longitude',
                'Precisão GPS (m)', 'Altitude (m)', 'Origem da localização', 'Fotografias', 'Versão do formulário']
            : ['code', 'technician', 'collected_at', 'synced_at', 'status', 'latitude', 'longitude',
                'gps_accuracy_m', 'altitude_m', 'location_source', 'photos_count', 'form_version'];

        $project = $req->isMultiProject() ? ['project_id', 'project_name'] : [];
        $tail = $req->labels ? ['Link no painel', 'ID do registo'] : ['admin_url', 'record_uuid'];
        if ($withPhotoLinks) {
            $tail[] = $req->labels ? 'Links das fotografias' : 'photo_urls';
            $tail[] = $req->labels ? 'Códigos das fotografias' : 'photo_codes';
        }

        return [...$project, ...$base, ...array_map(fn ($f) => $req->labels ? $f['label'] : $f['key'], array_values($fields)), ...$tail];
    }

    /** @return list<mixed> */
    private function row(ExportRequest $req, Record $r, array $fields, bool $withPhotoLinks = false): array
    {
        $tz = config('geotrack.display_timezone');
        $date = fn (?Carbon $d) => $d?->copy()->timezone($tz)->format($req->labels ? 'd/m/Y H:i' : 'Y-m-d\TH:i:sP');
        $formFields = $r->formVersion?->fields() ?? [];
        $data = $r->form_data ?? [];

        $answers = [];
        foreach ($fields as $key => $f) {
            $def = $formFields[$key] ?? $f['def'];
            $visible = $this->conditions->passes($def['show_if'] ?? null, $data);
            $answers[] = $visible && array_key_exists($key, $data) ? $this->cell($req, $def, $data[$key]) : null;
        }

        $project = $req->isMultiProject() ? [$r->project->uuid, $r->project->name] : [];
        $status = $req->labels ? ($r->status === 'draft' ? 'Rascunho' : 'Completo') : $r->status;
        $source = $req->labels ? ($r->location_source === 'manual' ? 'Manual' : 'GPS') : $r->location_source;

        $row = [
            ...$project,
            $r->code, $r->user->name, $date($r->client_created_at), $date($r->synced_at), $status,
            $r->latitude, $r->longitude,
            $r->gps_accuracy !== null ? round($r->gps_accuracy, 1) : null,
            $r->altitude !== null ? round($r->altitude, 1) : null,
            $r->latitude !== null ? $source : null,
            $r->photos_count, $r->formVersion?->version,
            ...$answers,
            RecordResource::getUrl('view', ['record' => $r], panel: 'admin'),
            $r->uuid,
        ];

        if ($withPhotoLinks) {
            $row[] = $r->photos->map(fn (Photo $p) => route('admin.photo', $p->uuid))->implode(' | ');
            $row[] = $r->photos->map(fn (Photo $p) => $p->code($r->code))->implode(' | ');
        }

        return $row;
    }

    private function cell(ExportRequest $req, array $def, mixed $v): mixed
    {
        $type = FieldType::tryFrom($def['type'] ?? '');
        $label = fn ($x) => collect($def['options'] ?? [])->firstWhere('value', (string) $x)['label'] ?? (string) $x;

        return match ($type) {
            FieldType::Boolean => $req->labels ? ($v ? 'Sim' : 'Não') : (int) (bool) $v,
            FieldType::SingleSelect => $req->labels ? $label($v) : (string) $v,
            FieldType::MultiSelect => collect((array) $v)->map(fn ($x) => $req->labels ? $label($x) : (string) $x)->implode('; '),
            FieldType::Integer, FieldType::Counter, FieldType::Rating => is_numeric($v) ? (int) $v : $v,
            FieldType::Decimal, FieldType::Slider => is_numeric($v) ? $v + 0 : $v,
            FieldType::Date => $req->labels && is_string($v) ? Carbon::parse($v)->format('d/m/Y') : $v,
            default => $this->freeText($req, is_array($v) ? implode('; ', $v) : (is_bool($v) ? (int) $v : $v)),
        };
    }

    /**
     * Texto escrito pelos técnicos não pode virar fórmula no Excel (injeção de fórmulas). No CSV, um texto livre
     * começado por = + - @ (ou tab/CR) leva um apóstrofo à frente; no XLSX todas as strings são escritas como
     * texto (xlsxRow), por isso o valor fica igual. Números continuam números.
     */
    private function freeText(ExportRequest $req, mixed $v): mixed
    {
        if ($req->format === 'csv' && is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$v;
        }

        return $v;
    }

    /** No XLSX as strings vão sempre como texto (o OpenSpout transforma "=..." numa fórmula). */
    private function xlsxRow(array $values, ?Style $style = null): Row
    {
        return new Row(array_map(
            fn ($v) => is_string($v) ? new StringCell($v, null) : Cell::fromValue($v),
            array_values($values),
        ), $style);
    }

    // ================================================================== dados

    private function query(ExportRequest $req): Builder
    {
        return Record::query()
            ->whereIn('project_id', $req->projects->pluck('id'))
            ->when($req->from, fn ($q, $d) => $q->where('client_created_at', '>=', $d->copy()->startOfDay()))
            ->when($req->until, fn ($q, $d) => $q->where('client_created_at', '<=', $d->copy()->endOfDay()))
            ->when($req->userId, fn ($q, $id) => $q->where('user_id', $id))
            ->with(['project:id,uuid,name', 'user:id,name', 'formVersion', 'photos'])
            ->withCount('photos');
    }

    /** Percorre os registos por blocos, pela ordem projeto → data de recolha. */
    private function each(ExportRequest $req, callable $fn): int
    {
        $n = 0;
        $this->query($req)->orderBy('project_id')->orderBy('client_created_at')->orderBy('id')
            ->chunk(self::CHUNK, function ($records) use ($fn, &$n) {
                foreach ($records as $r) {
                    $fn($r);
                    $n++;
                }
            });

        return $n;
    }

    // ================================================================== formatos

    private function xlsx(ExportRequest $req, array $fields, string $path): int
    {
        $options = new XlsxOptions;
        $writer = new XlsxWriter($options);
        $writer->openToFile($path);
        $bold = (new Style)->setFontBold();

        // Folha 1: registos
        $writer->getCurrentSheet()->setName('Registos');
        $writer->addRow($this->xlsxRow($this->header($req, $fields), $bold));
        $count = $this->each($req, fn (Record $r) => $writer->addRow($this->xlsxRow($this->row($req, $r, $fields))));

        // Folha 2: fotografias (uma linha por foto, sempre associada a projeto e registo — ponto 23)
        $writer->addNewSheetAndMakeItCurrent()->setName('Fotografias');
        $writer->addRow($this->xlsxRow($req->labels
            ? ['Projeto', 'Código do registo', 'Código da fotografia', 'N.º', 'Principal', 'Data', 'Ficheiro', 'Link no painel', 'ID do registo']
            : ['project_name', 'record_code', 'photo_code', 'position', 'is_primary', 'captured_at', 'file', 'admin_url', 'record_uuid'], $bold));
        $this->each($req, function (Record $r) use ($writer, $req) {
            foreach ($r->photos as $p) {
                $writer->addRow($this->xlsxRow([
                    $r->project->name, $r->code, $p->code($r->code), $p->position + 1,
                    $req->labels ? ($p->is_primary ? 'Sim' : 'Não') : (int) $p->is_primary,
                    $p->captured_at?->copy()->timezone(config('geotrack.display_timezone'))->format('d/m/Y H:i'),
                    $p->storage_key ? basename($p->storage_key) : ($req->labels ? 'ainda não recebida' : null),
                    $p->isUploaded() ? route('admin.photo', $p->uuid) : null,
                    $r->uuid,
                ]));
            }
        });

        // Folha 3: dicionário das perguntas (chave, texto, tipo, opções)
        $writer->addNewSheetAndMakeItCurrent()->setName('Perguntas');
        $writer->addRow($this->xlsxRow(['Secção', 'Pergunta', 'Chave interna', 'Tipo', 'Opções (valor = texto)'], $bold));
        foreach ($fields as $f) {
            $type = FieldType::tryFrom($f['def']['type']);
            $writer->addRow($this->xlsxRow([
                $f['section'], $f['def']['label'], $f['key'], $type?->label() ?? $f['def']['type'],
                collect($f['def']['options'] ?? [])->map(fn ($o) => "{$o['value']} = {$o['label']}")->implode('; '),
            ]));
        }

        $writer->close();

        return $count;
    }

    private function csv(ExportRequest $req, array $fields, string $path): int
    {
        // ";" + BOM: abre corretamente no Excel em português (vírgula é o separador decimal).
        $options = new CsvOptions;
        $options->FIELD_DELIMITER = ';';
        $options->SHOULD_ADD_BOM = true;

        $writer = new CsvWriter($options);
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($this->header($req, $fields, withPhotoLinks: true)));
        $count = $this->each($req, fn (Record $r) => $writer->addRow(Row::fromValues(
            array_map(fn ($v) => is_float($v) && $req->labels ? str_replace('.', ',', (string) $v) : $v, $this->row($req, $r, $fields, withPhotoLinks: true))
        )));
        $writer->close();

        return $count;
    }

    private function geojson(ExportRequest $req, array $fields, string $path): int
    {
        $header = $this->header($req, $fields, withPhotoLinks: true);
        $fh = fopen($path, 'w');
        fwrite($fh, '{"type":"FeatureCollection","features":[');
        $first = true;
        $count = 0;

        $this->each($req, function (Record $r) use ($req, $fields, $header, $fh, &$first, &$count) {
            if ($r->latitude === null || $r->longitude === null) {
                return; // GeoJSON só tem pontos com localização
            }
            $count++;
            $feature = [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [round($r->longitude, 7), round($r->latitude, 7)]],
                'properties' => array_filter(array_combine($header, $this->row($req, $r, $fields, withPhotoLinks: true)), fn ($v) => $v !== null),
            ];
            fwrite($fh, ($first ? '' : ',')."\n".json_encode($feature, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $first = false;
        });

        fwrite($fh, "\n]}\n");
        fclose($fh);

        return $count;
    }
}
