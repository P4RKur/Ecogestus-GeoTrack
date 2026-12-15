<?php

namespace Tests\Feature;

use App\Filament\Pages\ProjectMap;
use App\Filament\Resources\Tracks\Pages\ViewTrack;
use App\Models\Project;
use App\Models\Record;
use App\Models\Track;
use App\Models\TrackPoint;
use App\Models\User;
use App\Services\Export\MapExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class MapExportTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private User $carlos;

    private User $ana;

    private Project $sv;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->carlos = $this->technician(['name' => 'Carlos Neto']);
        $this->ana = $this->technician(['name' => 'Ana Lopes']);
        $this->sv = $this->saoVicente([$this->carlos, $this->ana]);

        // Carlos: 2 registos com GPS (um com caracteres especiais), 1 sem GPS; 1 percurso com 1 paragem.
        Sanctum::actingAs($this->carlos);
        $this->postJson('/api/v1/sync/push', ['records' => [
            $this->recordPayload($this->sv, ['form_data' => ['localidade' => 'Rua A & B <Norte>']]),
            $this->recordPayload($this->sv, ['latitude' => 16.8871, 'longitude' => -24.9879]),
            $this->recordPayload($this->sv, ['latitude' => null, 'longitude' => null, 'gps_accuracy' => null]),
        ]])->assertOk();
        $this->postTrack('andar, parar 5 min, andar');

        // Ana: 1 registo e 1 percurso.
        Sanctum::actingAs($this->ana);
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($this->sv)]])->assertOk();
        $this->postTrack('de carro e paragem no fim');
    }

    protected function tearDown(): void
    {
        array_map(fn ($f) => @unlink($f), $this->files);
        parent::tearDown();
    }

    private function postTrack(string $case): void
    {
        $points = collect(json_decode(file_get_contents(base_path('../docs/fixtures/tracks.json')), true))
            ->firstWhere('name', $case)['points'];
        $this->postJson('/api/v1/tracks', [
            'uuid' => (string) Str::uuid7(), 'project_uuid' => $this->sv->uuid,
            'started_at' => $points[0]['t'], 'ended_at' => end($points)['t'], 'points' => $points,
        ])->assertOk();
    }

    private function export(string $format, ?User $technician = null, bool $tracks = true, bool $stops = true): array
    {
        $file = app(MapExporter::class)->export($this->sv, $format, $technician, $tracks, $stops);
        $this->files[] = $file['path'];

        return $file;
    }

    private function gpx(array $file): \SimpleXMLElement
    {
        $xml = simplexml_load_file($file['path']);
        $this->assertNotFalse($xml, 'GPX inválido');
        $xml->registerXPathNamespace('g', 'http://www.topografix.com/GPX/1/1');

        return $xml;
    }

    private function kml(string $content): \SimpleXMLElement
    {
        $xml = simplexml_load_string($content);
        $this->assertNotFalse($xml, 'KML inválido');
        $xml->registerXPathNamespace('k', 'http://www.opengis.net/kml/2.2');

        return $xml;
    }

    private function stopsCount(): int
    {
        return Track::withCount('stopSegments')->get()->sum('stop_segments_count');
    }

    public function test_gpx_has_waypoints_stops_and_tracks(): void
    {
        $file = $this->export('gpx');
        $xml = $this->gpx($file);

        $this->assertSame(3, $file['records']); // o registo sem GPS fica de fora
        $this->assertSame(2, $file['tracks']);
        $this->assertSame('1.1', (string) $xml['version']);

        $this->assertGreaterThan(0, $this->stopsCount());
        $this->assertCount(3 + $this->stopsCount(), $xml->xpath('//g:wpt'));
        $this->assertCount(2, $xml->xpath('//g:trk'));

        // Todos os pontos com precisão aceitável (≤ 50 m), sem simplificação.
        $expected = TrackPoint::where(fn ($q) => $q->whereNull('accuracy')->orWhere('accuracy', '<=', 50))->count();
        $this->assertCount($expected, $xml->xpath('//g:trkpt'));

        $wpt = $xml->xpath('//g:wpt')[0];
        $this->assertNotEmpty((string) $wpt['lat']);
        $this->assertStringContainsString('SV-', (string) $wpt->name);
        $descs = implode("\n", array_map('strval', $xml->xpath('//g:wpt/g:desc')));
        $this->assertStringContainsString('Rua A & B <Norte>', $descs);
        $this->assertStringEndsWith('.gpx', $file['name']);
    }

    public function test_kml_has_folders_styles_and_answers(): void
    {
        $file = $this->export('kml');
        $xml = $this->kml(file_get_contents($file['path']));

        $folders = array_map('strval', $xml->xpath('//k:Folder/k:name'));
        $this->assertContains('Registos (3)', $folders);
        $this->assertContains('Percursos (2)', $folders);
        $this->assertCount(3, $xml->xpath('//k:Placemark[k:Point][k:styleUrl="#registo"]'));
        $this->assertCount(2, $xml->xpath('//k:Placemark[k:LineString]'));
        $this->assertCount($this->stopsCount(), $xml->xpath('//k:Placemark[k:styleUrl="#paragem"]'));

        // Respostas legíveis em ExtendedData.
        $values = array_map('strval', $xml->xpath('//k:ExtendedData/k:Data/k:value'));
        $this->assertContains('Rua A & B <Norte>', $values);

        // Coordenadas KML: lng,lat
        $coords = (string) $xml->xpath('//k:Placemark[k:styleUrl="#registo"]/k:Point/k:coordinates')[0];
        [$lng, $lat] = array_map('floatval', explode(',', $coords));
        $this->assertLessThan(0, $lng);
        $this->assertGreaterThan(0, $lat);
    }

    public function test_kmz_is_zip_with_doc_kml(): void
    {
        $file = $this->export('kmz');
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file['path']) === true);
        $this->assertSame('doc.kml', $zip->getNameIndex(0));
        $xml = $this->kml($zip->getFromName('doc.kml'));
        $zip->close();

        $this->assertCount(2, $xml->xpath('//k:Placemark[k:LineString]'));
    }

    public function test_geojson_features(): void
    {
        $file = $this->export('geojson', stops: false);
        $json = json_decode(file_get_contents($file['path']), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('FeatureCollection', $json['type']);
        $types = collect($json['features'])->countBy(fn ($f) => $f['geometry']['type']);
        $this->assertSame(3, $types['Point']); // sem paragens
        $this->assertSame(2, $types['LineString']);
        $this->assertLessThan(0, $json['features'][0]['geometry']['coordinates'][0]); // lng primeiro
    }

    public function test_filters_by_technician_and_without_tracks(): void
    {
        $file = $this->export('gpx', $this->ana, tracks: false);
        $xml = $this->gpx($file);

        $this->assertSame(1, $file['records']);
        $this->assertSame(0, $file['tracks']);
        $this->assertCount(1, $xml->xpath('//g:wpt'));
        $this->assertCount(0, $xml->xpath('//g:trk'));
        $this->assertStringContainsString('ana-lopes', $file['name']);
    }

    public function test_single_track_export_and_audit(): void
    {
        $track = Track::where('user_id', $this->carlos->id)->firstOrFail();
        $file = app(MapExporter::class)->exportTrack($track, 'gpx');
        $this->files[] = $file['path'];
        $xml = $this->gpx($file);

        $this->assertCount(1, $xml->xpath('//g:trk'));
        $this->assertCount($track->stopSegments()->count(), $xml->xpath('//g:wpt'));
        $this->assertStringStartsWith('percurso-carlos-neto-', $file['name']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'track.exported']);
    }

    public function test_map_and_export_filter_by_date_range(): void
    {
        // a Ana trabalhou no dia 4 (o Carlos ficou no dia 2, a data dos dados de exemplo)
        Record::where('user_id', $this->ana->id)->update(['client_created_at' => '2026-10-04 10:00:00+00']);
        Track::where('user_id', $this->ana->id)->update([
            'started_at' => '2026-10-03 22:30:00+00', 'ended_at' => '2026-10-03 23:30:00+00', // 23:30–00:30 em Lisboa
        ]);
        $this->actingAs($this->admin());

        $page = Livewire::test(ProjectMap::class)->set('project', $this->sv->uuid)->set('showTracks', true);
        $this->assertCount(3, $page->instance()->points());

        $page->set('from', '2026-10-04')->set('to', '2026-10-04')->assertSee('em 04/10/2026');
        $this->assertCount(1, $page->instance()->points());
        $this->assertCount(1, $page->instance()->tracks()); // atravessa a meia-noite: conta no dia 4

        $page->set('from', '2026-10-02')->set('to', '2026-10-02');
        $this->assertCount(2, $page->instance()->points());
        $this->assertCount(1, $page->instance()->tracks());

        $page->set('from', '2026-10-05')->set('to', '');
        $this->assertCount(0, $page->instance()->points());

        $page->call('clearDates');
        $this->assertCount(3, $page->instance()->points());

        // a exportação leva o mesmo intervalo (e as datas trocadas também servem)
        $file = app(MapExporter::class)->export($this->sv, 'geojson', from: '2026-10-04', to: '2026-10-03');
        $this->files[] = $file['path'];
        $this->assertSame([1, 1], [$file['records'], $file['tracks']]);
        $this->assertStringContainsString('-20261003-a-20261004-', $file['name']);
    }

    public function test_map_starts_with_project_cards_covering_the_busiest_zone(): void
    {
        // um registo longe (Praia, ~250 km): fica fora da zona mais concentrada do Mindelo
        Record::where('user_id', $this->ana->id)->update(['latitude' => 14.9330, 'longitude' => -23.5133]);
        $empty = $this->saoVicente([], ['name' => 'Projeto sem registos']);
        $empty->update(['status' => 'active']);
        $draft = $this->saoVicente([], ['name' => 'Projeto em rascunho']);
        $draft->update(['status' => 'draft']);
        $this->actingAs($this->admin());

        $page = Livewire::test(ProjectMap::class)
            ->assertOk()
            ->assertSet('project', null)
            ->assertDontSee('Mostrar percursos') // ainda sem mapa: primeiro os cartões
            ->assertSee('Projeto sem registos')->assertSee('Ainda sem registos com localização')
            ->assertSeeHtml('images/geotrack-mark.svg')
            ->assertDontSee('Projeto em rascunho');
        $this->assertFalse($page->instance()->getAction('exportMap')?->isVisible() ?? false);

        $cards = collect($page->instance()->projectCards())->keyBy('name');
        $sv = $cards[$this->sv->name];
        $this->assertSame(3, $sv['records']);
        $this->assertCount(2, $sv['cover']['points'], 'Só os pontos da zona com mais registos (Mindelo).');
        $this->assertNull($cards['Projeto sem registos']['cover']);

        // abrir um cartão mostra o mapa do projeto; voltar limpa os filtros
        $page->call('openProject', $this->sv->uuid)
            ->assertSet('project', $this->sv->uuid)
            ->assertSee('Mostrar percursos')
            ->set('technician', $this->carlos->uuid)
            ->call('backToProjects')
            ->assertSet('project', null)
            ->assertSet('technician', null)
            ->assertSee('Projeto sem registos');
    }

    public function test_panel_map_shows_tracks_and_downloads(): void
    {
        $this->actingAs($this->admin());

        $page = Livewire::test(ProjectMap::class)
            ->set('project', $this->sv->uuid)
            ->set('showTracks', true)
            ->assertOk()
            ->assertSee('Mostrar percursos');
        $this->assertCount(2, $page->instance()->tracks());
        $this->assertCount(3, $page->instance()->points());
        $this->assertArrayHasKey($this->carlos->uuid, $page->instance()->getTechnicianOptions());

        $page->set('technician', $this->ana->uuid);
        $this->assertCount(1, $page->instance()->tracks());

        $page->callAction('exportMap', ['format' => 'kmz', 'tracks' => true, 'stops' => true])
            ->assertHasNoFormErrors()
            ->assertFileDownloaded();
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.map_exported']);

        Livewire::test(ViewTrack::class, ['record' => Track::firstOrFail()->getRouteKey()])
            ->assertSee('Exportar')
            ->callAction('export_gpx')
            ->assertFileDownloaded();
    }
}
