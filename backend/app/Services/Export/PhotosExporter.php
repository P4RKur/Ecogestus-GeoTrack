<?php

namespace App\Services\Export;

use App\Models\Photo;
use App\Models\Project;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Options as CsvOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use Throwable;

/**
 * ZIP com as fotografias de um projeto ou de todos, todas na mesma pasta com o nome do código
 * (SV-2026-000040-1.jpg), mais fotografias.csv com o código, o registo, o projeto, o técnico, a data e as
 * coordenadas de cada uma. As mesmas fotografias que a Galeria mostra: já enviadas, de registos não apagados.
 * Só lê: nunca altera fotografias nem registos.
 */
class PhotosExporter
{
    /**
     * @param  Collection<int, Project>  $projects
     * @return array{path: string, name: string, count: int}
     */
    public function export(Collection $projects, bool $allProjects): array
    {
        $path = tempnam(sys_get_temp_dir(), 'gtp');
        $zip = new ZipWriter($path);
        $csvPath = tempnam(sys_get_temp_dir(), 'gtc');

        $options = new CsvOptions;
        $options->FIELD_DELIMITER = ';';
        $options->SHOULD_ADD_BOM = true; // abre bem no Excel em português
        $csv = new CsvWriter($options);
        $csv->openToFile($csvPath);
        $csv->addRow(Row::fromValues(['ficheiro', 'fotografia', 'registo', 'projeto', 'tecnico', 'data_hora', 'latitude', 'longitude', 'no_zip']));

        $tz = config('geotrack.display_timezone');
        $used = [];
        $count = 0;

        foreach ($this->query($projects)->lazy(200) as $photo) {
            $recordCode = $photo->record->code ?? '—';
            $name = $this->uniqueName($photo->downloadName($recordCode), $used);
            $taken = $photo->captured_at ?? $photo->record?->client_created_at;

            $included = $this->addPhoto($zip, $photo, $name, $taken);
            $count += $included ? 1 : 0;

            $csv->addRow(Row::fromValues([
                $name,
                $photo->code($recordCode),
                $recordCode,
                $this->safe($photo->project->name ?? ''),
                $this->safe($photo->record->user->name ?? ''),
                $taken?->copy()->timezone($tz)->format('d/m/Y H:i') ?? '',
                $this->coord($photo->latitude ?? $photo->record?->latitude),
                $this->coord($photo->longitude ?? $photo->record?->longitude),
                $included ? 'Sim' : 'Não (ficheiro em falta no armazenamento)',
            ]));
        }

        $csv->close();
        $zip->addFile('fotografias.csv', $csvPath);
        $zip->close();
        @unlink($csvPath);

        $base = match (true) {
            $allProjects => 'geotrack-fotografias-todos-os-projetos',
            $projects->count() === 1 => 'geotrack-fotografias-'.str($projects->first()->name)->ascii()->slug(),
            default => 'geotrack-fotografias-'.$projects->count().'-projetos',
        };

        return ['path' => $path, 'name' => $base.'-'.now()->format('Ymd-Hi').'.zip', 'count' => $count];
    }

    /** As fotografias que a Galeria mostra, por projeto e pela ordem dos códigos. */
    private function query(Collection $projects)
    {
        return Photo::query()
            ->select('photos.*')
            ->join('records', 'records.id', '=', 'photos.record_id')
            ->whereNull('records.deleted_at')
            ->whereNotNull('photos.uploaded_at')
            ->whereIn('photos.project_id', $projects->pluck('id')->all())
            ->orderBy('records.code')->orderBy('photos.number')->orderBy('photos.position')->orderBy('photos.id')
            ->with(['record:id,code,user_id,client_created_at,latitude,longitude', 'record.user:id,name', 'project:id,name']);
    }

    /** Copia a fotografia do armazenamento para o ZIP (uma de cada vez, sem a guardar toda em memória). */
    private function addPhoto(ZipWriter $zip, Photo $photo, string $name, $taken): bool
    {
        $tmp = tempnam(sys_get_temp_dir(), 'gtf');
        try {
            $in = Photo::disk()->readStream($photo->storage_key);
            if (! $in) {
                return false;
            }
            $out = fopen($tmp, 'wb');
            stream_copy_to_stream($in, $out);
            fclose($out);
            fclose($in);
            $zip->addFile($name, $tmp, $taken);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false; // fica no .csv como "em falta"; o resto do ZIP continua
        } finally {
            @unlink($tmp);
        }
    }

    /** Nomes repetidos (projetos com o mesmo prefixo de código) ganham _2, _3… */
    private function uniqueName(string $name, array &$used): string
    {
        $candidate = $name;
        for ($i = 2; isset($used[strtolower($candidate)]); $i++) {
            $candidate = preg_replace('/(\.[^.]+)$/', "_{$i}$1", $name);
        }
        $used[strtolower($candidate)] = true;

        return $candidate;
    }

    /** Texto livre não pode virar fórmula no Excel (=, +, -, @). */
    private function safe(string $v): string
    {
        return $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
    }

    private function coord(?float $v): string
    {
        return $v === null ? '' : str_replace('.', ',', (string) round($v, 6));
    }
}
