<?php

namespace App\Services\Export;

use App\Filament\Resources\Records\RecordResource;
use App\Filament\Resources\Records\Tables\RecordsTable;
use App\Models\Project;
use App\Models\Record;
use App\Models\Track;
use App\Models\TrackPoint;
use App\Models\TrackSegment;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Tracks\TrackAnalyzer;
use App\Support\FormAnswers;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use XMLWriter;
use ZipArchive;

/**
 * Exporta o mapa de um projeto — os registos (pontos) e, opcionalmente, os percursos (linhas)
 * e as suas paragens — para GPX, KML, KMZ ou GeoJSON, com os mesmos filtros da página Mapa.
 *
 * - GPX 1.1: registos e paragens como <wpt>, percursos como <trk> (Garmin, OsmAnd, QGIS…)
 * - KML 2.2 / KMZ: pastas Registos / Percursos / Paragens, com estilos e as respostas do
 *   formulário em ExtendedData (Google Earth, My Maps, QGIS)
 * - GeoJSON: Point + LineString (QGIS, ArcGIS, web)
 */
class MapExporter
{
    public const FORMATS = [
        'gpx' => 'GPX (.gpx)',
        'kml' => 'KML (.kml)',
        'kmz' => 'KMZ (.kmz)',
        'geojson' => 'GeoJSON (.geojson)',
    ];

    private const BRAND = '0D806B'; // verde do tema (protótipo Figma)

    private const STOP = 'C8741E';

    /** @return array{path: string, name: string, records: int, tracks: int} */
    public function export(
        Project $project,
        string $format,
        ?User $technician = null,
        bool $includeTracks = true,
        bool $includeStops = true,
        ?User $by = null,
        ?string $from = null,
        ?string $to = null,
    ): array {
        if (! isset(self::FORMATS[$format])) {
            throw new \InvalidArgumentException("Formato desconhecido: {$format}");
        }
        @set_time_limit(0);

        [$start, $end] = self::period($from, $to);

        $records = $project->records()
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->when($technician, fn ($q) => $q->where('user_id', $technician->id))
            ->when($start, fn ($q) => $q->where('client_created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('client_created_at', '<=', $end))
            ->with(['user:id,name', 'formVersion'])
            ->orderBy('client_created_at')
            ->get();

        $tracks = $includeTracks
            ? $project->tracks()
                ->when($technician, fn ($q) => $q->where('user_id', $technician->id))
                ->when($start, fn ($q) => $q->where('ended_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('started_at', '<=', $end))
                ->with(['user:id,name', 'segments'])
                ->orderBy('started_at')
                ->get()
            : collect();

        $path = tempnam(sys_get_temp_dir(), 'gtm');
        $name = $this->fileName($project, $technician, $format, $from, $to);

        match ($format) {
            'gpx' => $this->gpx($path, $project, $records, $tracks, $includeStops),
            'kml' => $this->kml($path, $project, $records, $tracks, $includeStops),
            'kmz' => $this->kmz($path, $project, $records, $tracks, $includeStops),
            'geojson' => $this->geojson($path, $records, $tracks, $includeStops),
        };

        AuditLogger::log('project.map_exported', $project, changes: [
            'format' => $format,
            'records' => $records->count(),
            'tracks' => $tracks->count(),
            'technician' => $technician?->id,
            'from' => $from,
            'to' => $to,
        ], user: $by);

        return ['path' => $path, 'name' => $name, 'records' => $records->count(), 'tracks' => $tracks->count()];
    }

    /** Um só percurso (página do percurso). */
    public function exportTrack(Track $track, string $format, ?User $by = null): array
    {
        $project = $track->project;
        $tracks = collect([$track->load(['user:id,name', 'segments'])]);
        $path = tempnam(sys_get_temp_dir(), 'gtm');

        match ($format) {
            'gpx' => $this->gpx($path, $project, collect(), $tracks, true),
            'kml' => $this->kml($path, $project, collect(), $tracks, true),
            'kmz' => $this->kmz($path, $project, collect(), $tracks, true),
            'geojson' => $this->geojson($path, collect(), $tracks, true),
        };

        AuditLogger::log('track.exported', $track, $project, ['format' => $format], $by);

        $when = $track->started_at->timezone(config('geotrack.display_timezone'))->format('Ymd-Hi');

        return [
            'path' => $path,
            'name' => 'percurso-'.Str::slug(Str::ascii($track->user->name)).'-'.$when.'.'.$format,
            'records' => 0,
            'tracks' => 1,
        ];
    }

    /**
     * Intervalo de dias (AAAA-MM-DD, na hora de Lisboa) em instantes UTC; extremos vazios ou inválidos
     * ficam em aberto. Um percurso entra se se cruzar com o intervalo (começou antes do fim e acabou depois do início).
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    public static function period(?string $from, ?string $to): array
    {
        $tz = config('geotrack.display_timezone');
        $day = fn (?string $d) => $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? Carbon::parse($d, $tz) : null;
        [$a, $b] = [$day($from), $day($to)];
        if ($a && $b && $a->gt($b)) {
            [$a, $b] = [$b, $a];
        }

        return [$a?->startOfDay()->utc(), $b?->endOfDay()->utc()];
    }

    private function fileName(Project $project, ?User $technician, string $format, ?string $from = null, ?string $to = null): string
    {
        [$start, $end] = self::period($from, $to);
        $tz = config('geotrack.display_timezone');
        $dates = collect([$start, $end])->filter()->map(fn ($d) => $d->copy()->timezone($tz)->format('Ymd'))->unique()->implode('-a-');

        return 'mapa-'.Str::slug(Str::ascii($project->name))
            .($technician ? '-'.Str::slug(Str::ascii($technician->name)) : '')
            .($dates ? '-'.$dates : '')
            .'-'.now()->format('Ymd-Hi').'.'.$format;
    }

    // ================================================================== conteúdo comum

    private function recordTitle(Record $r): string
    {
        $title = RecordsTable::title($r);

        return trim(($r->code ?? 'Registo').($title !== '—' ? ' · '.$title : ''));
    }

    /** @return list<array{label: string, value: string, key: string}> respostas visíveis, com etiquetas */
    private function answers(Record $r): array
    {
        return collect(FormAnswers::sections($r->formVersion, $r->form_data ?? []))
            ->flatMap(fn ($s) => $s['rows'])
            ->values()
            ->all();
    }

    private function recordSummary(Record $r): array
    {
        $tz = config('geotrack.display_timezone');

        return array_filter([
            'Técnico' => $r->user?->name,
            'Recolhido em' => $r->client_created_at?->timezone($tz)->format('d/m/Y H:i'),
            'Precisão GPS' => $r->gps_accuracy !== null ? '±'.round($r->gps_accuracy).' m' : null,
            'Localização' => $r->location_source === 'manual' ? 'ajustada manualmente' : null,
        ]);
    }

    private function recordUrl(Record $r): string
    {
        return RecordResource::getUrl('view', ['record' => $r], panel: 'admin');
    }

    private function trackTitle(Track $t): string
    {
        return 'Percurso · '.$t->user->name.' · '.$t->started_at->timezone(config('geotrack.display_timezone'))->format('d/m/Y H:i');
    }

    private function trackSummary(Track $t): string
    {
        return Track::formatDistance($t->distance_m).' · '.Track::formatDuration($t->duration_s)
            .' · vel. média em movimento '.number_format($t->avg_moving_speed_kmh, 1, ',', '.').' km/h · '.$t->stops.' paragem(ns)';
    }

    private function stopTitle(TrackSegment $s): string
    {
        $tz = config('geotrack.display_timezone');

        return 'Paragem '.$s->started_at->timezone($tz)->format('H:i').'–'.$s->ended_at->timezone($tz)->format('H:i')
            .' · '.Track::formatDuration($s->duration_s);
    }

    /** Pontos de um percurso com precisão aceitável, em blocos (percursos longos têm milhares). */
    private function eachPoint(Track $t, callable $fn): void
    {
        // Os pontos são inseridos por ordem temporal, por isso a ordem do id é a do percurso.
        TrackPoint::query()
            ->where('track_id', $t->id)
            ->where(fn ($q) => $q->whereNull('accuracy')->orWhere('accuracy', '<=', TrackAnalyzer::MAX_ACCURACY_M))
            ->select(['id', 'recorded_at', 'latitude', 'longitude', 'altitude'])
            ->chunkById(2000, fn ($points) => $points->each($fn));
    }

    // ================================================================== GPX

    private function gpx(string $path, Project $project, Collection $records, Collection $tracks, bool $stops): void
    {
        $x = $this->writer($path);
        $x->startElement('gpx');
        $x->writeAttribute('version', '1.1');
        $x->writeAttribute('creator', 'EcoGestus GeoTrack');
        $x->writeAttribute('xmlns', 'http://www.topografix.com/GPX/1/1');

        $x->startElement('metadata');
        $x->writeElement('name', $project->name);
        $x->writeElement('time', now()->toIso8601ZuluString());
        $x->endElement();

        foreach ($records as $r) {
            $x->startElement('wpt');
            $x->writeAttribute('lat', $this->coord($r->latitude));
            $x->writeAttribute('lon', $this->coord($r->longitude));
            if ($r->altitude !== null) {
                $x->writeElement('ele', (string) round($r->altitude, 1));
            }
            if ($r->client_created_at) {
                $x->writeElement('time', $r->client_created_at->toIso8601ZuluString());
            }
            $x->writeElement('name', $this->recordTitle($r));
            $x->writeElement('desc', collect($this->recordSummary($r))->map(fn ($v, $k) => "{$k}: {$v}")
                ->merge(collect($this->answers($r))->map(fn ($a) => "{$a['label']}: {$a['value']}"))
                ->implode("\n"));
            $x->startElement('link');
            $x->writeAttribute('href', $this->recordUrl($r));
            $x->writeElement('text', 'Abrir no painel');
            $x->endElement();
            $x->writeElement('sym', 'Flag, Green');
            $x->writeElement('type', 'Registo');
            $x->endElement();
            $x->flush();
        }

        foreach ($tracks as $t) {
            if ($stops) {
                foreach ($t->segments->where('state', 'stopped')->whereNotNull('latitude') as $s) {
                    $x->startElement('wpt');
                    $x->writeAttribute('lat', $this->coord($s->latitude));
                    $x->writeAttribute('lon', $this->coord($s->longitude));
                    $x->writeElement('time', $s->started_at->toIso8601ZuluString());
                    $x->writeElement('name', $this->stopTitle($s));
                    $x->writeElement('desc', $t->user->name);
                    $x->writeElement('sym', 'Flag, Red');
                    $x->writeElement('type', 'Paragem');
                    $x->endElement();
                }
            }

            $x->startElement('trk');
            $x->writeElement('name', $this->trackTitle($t));
            $x->writeElement('desc', $this->trackSummary($t));
            $x->writeElement('type', 'Percurso');
            $x->startElement('trkseg');
            $this->eachPoint($t, function ($p) use ($x) {
                $x->startElement('trkpt');
                $x->writeAttribute('lat', $this->coord($p->latitude));
                $x->writeAttribute('lon', $this->coord($p->longitude));
                if ($p->altitude !== null) {
                    $x->writeElement('ele', (string) round($p->altitude, 1));
                }
                $x->writeElement('time', $p->recorded_at->toIso8601ZuluString());
                $x->endElement();
            });
            $x->endElement(); // trkseg
            $x->endElement(); // trk
            $x->flush();
        }

        $x->endElement();
        $x->endDocument();
        $x->flush();
    }

    // ================================================================== KML / KMZ

    private function kml(string $path, Project $project, Collection $records, Collection $tracks, bool $stops): void
    {
        $x = $this->writer($path);
        $x->startElement('kml');
        $x->writeAttribute('xmlns', 'http://www.opengis.net/kml/2.2');
        $x->startElement('Document');
        $x->writeElement('name', $project->name);
        $x->writeElement('description', 'Exportado do EcoGestus GeoTrack em '.now()->timezone(config('geotrack.display_timezone'))->format('d/m/Y H:i'));

        $this->kmlIconStyle($x, 'registo', self::BRAND, 'http://maps.google.com/mapfiles/kml/paddle/grn-circle.png');
        $this->kmlIconStyle($x, 'paragem', self::STOP, 'http://maps.google.com/mapfiles/kml/paddle/orange-square.png');
        $x->startElement('Style');
        $x->writeAttribute('id', 'percurso');
        $x->startElement('LineStyle');
        $x->writeElement('color', $this->kmlColor(self::BRAND));
        $x->writeElement('width', '4');
        $x->endElement();
        $x->endElement();

        if ($records->isNotEmpty()) {
            $x->startElement('Folder');
            $x->writeElement('name', 'Registos ('.$records->count().')');
            foreach ($records as $r) {
                $x->startElement('Placemark');
                $x->writeElement('name', $this->recordTitle($r));
                $x->startElement('description');
                $x->writeCdata($this->kmlDescription($r));
                $x->endElement();
                if ($r->client_created_at) {
                    $x->startElement('TimeStamp');
                    $x->writeElement('when', $r->client_created_at->toIso8601ZuluString());
                    $x->endElement();
                }
                $x->writeElement('styleUrl', '#registo');
                $x->startElement('ExtendedData');
                $this->kmlData($x, 'codigo', 'Código', (string) $r->code);
                foreach ($this->recordSummary($r) as $label => $value) {
                    $this->kmlData($x, Str::slug(Str::ascii($label), '_'), $label, (string) $value);
                }
                foreach ($this->answers($r) as $a) {
                    $this->kmlData($x, $a['key'], $a['label'], $a['value']);
                }
                $this->kmlData($x, 'link', 'Link no painel', $this->recordUrl($r));
                $x->endElement(); // ExtendedData
                $x->startElement('Point');
                $x->writeElement('coordinates', $this->coord($r->longitude).','.$this->coord($r->latitude).','.round($r->altitude ?? 0, 1));
                $x->endElement();
                $x->endElement(); // Placemark
                $x->flush();
            }
            $x->endElement(); // Folder
        }

        if ($tracks->isNotEmpty()) {
            $x->startElement('Folder');
            $x->writeElement('name', 'Percursos ('.$tracks->count().')');
            foreach ($tracks as $t) {
                $x->startElement('Placemark');
                $x->writeElement('name', $this->trackTitle($t));
                $x->writeElement('description', $this->trackSummary($t));
                $x->startElement('TimeSpan');
                $x->writeElement('begin', $t->started_at->toIso8601ZuluString());
                $x->writeElement('end', $t->ended_at->toIso8601ZuluString());
                $x->endElement();
                $x->writeElement('styleUrl', '#percurso');
                $x->startElement('LineString');
                $x->writeElement('tessellate', '1');
                $x->startElement('coordinates');
                $this->eachPoint($t, fn ($p) => $x->text($this->coord($p->longitude).','.$this->coord($p->latitude).' '));
                $x->endElement(); // coordinates
                $x->endElement(); // LineString
                $x->endElement(); // Placemark

                if ($stops) {
                    foreach ($t->segments->where('state', 'stopped')->whereNotNull('latitude') as $s) {
                        $x->startElement('Placemark');
                        $x->writeElement('name', $this->stopTitle($s));
                        $x->writeElement('description', $t->user->name);
                        $x->startElement('TimeSpan');
                        $x->writeElement('begin', $s->started_at->toIso8601ZuluString());
                        $x->writeElement('end', $s->ended_at->toIso8601ZuluString());
                        $x->endElement();
                        $x->writeElement('styleUrl', '#paragem');
                        $x->startElement('Point');
                        $x->writeElement('coordinates', $this->coord($s->longitude).','.$this->coord($s->latitude).',0');
                        $x->endElement();
                        $x->endElement();
                    }
                }
                $x->flush();
            }
            $x->endElement(); // Folder
        }

        $x->endElement(); // Document
        $x->endElement(); // kml
        $x->endDocument();
        $x->flush();
    }

    private function kmz(string $path, Project $project, Collection $records, Collection $tracks, bool $stops): void
    {
        $kml = tempnam(sys_get_temp_dir(), 'gtk');
        $this->kml($kml, $project, $records, $tracks, $stops);

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFile($kml, 'doc.kml'); // nome convencional do KML dentro de um KMZ
        $zip->close();
        @unlink($kml);
    }

    private function kmlIconStyle(XMLWriter $x, string $id, string $hex, string $icon): void
    {
        $x->startElement('Style');
        $x->writeAttribute('id', $id);
        $x->startElement('IconStyle');
        $x->writeElement('color', $this->kmlColor($hex));
        $x->startElement('Icon');
        $x->writeElement('href', $icon);
        $x->endElement();
        $x->endElement();
        $x->endElement();
    }

    private function kmlData(XMLWriter $x, string $name, string $label, string $value): void
    {
        $x->startElement('Data');
        $x->writeAttribute('name', $name);
        $x->writeElement('displayName', $label);
        $x->writeElement('value', $value);
        $x->endElement();
    }

    /** Descrição em HTML (dentro de CDATA): tudo o que vem do terreno é escapado. */
    private function kmlDescription(Record $r): string
    {
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $rows = collect($this->recordSummary($r))->map(fn ($v, $k) => ['label' => $k, 'value' => $v])->values()
            ->merge($this->answers($r));

        $html = '<table>'.$rows->map(fn ($a) => '<tr><td><b>'.$e($a['label']).'</b></td><td>'.$e($a['value']).'</td></tr>')->implode('')
            .'</table><p><a href="'.$e($this->recordUrl($r)).'">Abrir no painel</a></p>';

        return str_replace(']]>', ']]]]><![CDATA[>', $html);
    }

    /** KML usa aabbggrr. */
    private function kmlColor(string $rgb): string
    {
        return 'ff'.strtolower(substr($rgb, 4, 2).substr($rgb, 2, 2).substr($rgb, 0, 2));
    }

    // ================================================================== GeoJSON

    private function geojson(string $path, Collection $records, Collection $tracks, bool $stops): void
    {
        $fh = fopen($path, 'w');
        fwrite($fh, '{"type":"FeatureCollection","features":[');
        $first = true;
        $emit = function (array $feature) use ($fh, &$first) {
            fwrite($fh, ($first ? '' : ',')."\n".json_encode($feature, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $first = false;
        };

        foreach ($records as $r) {
            $emit([
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [round($r->longitude, 7), round($r->latitude, 7)]],
                'properties' => [
                    'tipo' => 'registo',
                    'codigo' => $r->code,
                    'nome' => $this->recordTitle($r),
                    'tecnico' => $r->user?->name,
                    'recolhido_em' => $r->client_created_at?->toIso8601String(),
                    'precisao_m' => $r->gps_accuracy,
                    'link' => $this->recordUrl($r),
                    'respostas' => collect($this->answers($r))->mapWithKeys(fn ($a) => [$a['label'] => $a['value']])->all(),
                ],
            ]);
        }

        foreach ($tracks as $t) {
            $coords = [];
            $this->eachPoint($t, function ($p) use (&$coords) {
                $coords[] = [round($p->longitude, 7), round($p->latitude, 7)];
            });
            if (count($coords) >= 2) {
                $emit([
                    'type' => 'Feature',
                    'geometry' => ['type' => 'LineString', 'coordinates' => $coords],
                    'properties' => [
                        'tipo' => 'percurso',
                        'nome' => $this->trackTitle($t),
                        'tecnico' => $t->user->name,
                        'inicio' => $t->started_at->toIso8601String(),
                        'fim' => $t->ended_at->toIso8601String(),
                        'distancia_m' => $t->distance_m,
                        'duracao_s' => $t->duration_s,
                        'em_movimento_s' => $t->moving_s,
                        'parado_s' => $t->stopped_s,
                        'velocidade_media_movimento_kmh' => $t->avg_moving_speed_kmh,
                        'paragens' => $t->stops,
                    ],
                ]);
            }
            if ($stops) {
                foreach ($t->segments->where('state', 'stopped')->whereNotNull('latitude') as $s) {
                    $emit([
                        'type' => 'Feature',
                        'geometry' => ['type' => 'Point', 'coordinates' => [round($s->longitude, 7), round($s->latitude, 7)]],
                        'properties' => [
                            'tipo' => 'paragem',
                            'nome' => $this->stopTitle($s),
                            'tecnico' => $t->user->name,
                            'inicio' => $s->started_at->toIso8601String(),
                            'fim' => $s->ended_at->toIso8601String(),
                            'duracao_s' => $s->duration_s,
                        ],
                    ]);
                }
            }
        }

        fwrite($fh, "\n]}\n");
        fclose($fh);
    }

    // ================================================================== utilitários

    private function writer(string $path): XMLWriter
    {
        $x = new XMLWriter;
        $x->openUri($path);
        $x->setIndent(true);
        $x->setIndentString('  ');
        $x->startDocument('1.0', 'UTF-8');

        return $x;
    }

    private function coord(float $v): string
    {
        return rtrim(rtrim(number_format($v, 7, '.', ''), '0'), '.');
    }
}
