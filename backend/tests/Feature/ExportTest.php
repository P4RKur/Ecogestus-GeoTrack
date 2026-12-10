<?php

namespace Tests\Feature;

use App\Filament\Pages\Exports;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Jobs\RunDataExport;
use App\Models\DataExport;
use App\Models\Photo;
use App\Models\Project;
use App\Services\Export\ExportRequest;
use App\Services\Export\RecordsExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private Project $sv;

    private $carlos;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->carlos = $this->technician(['name' => 'Carlos Neto']);
        $this->sv = $this->saoVicente([$this->carlos]);
        Sanctum::actingAs($this->carlos);

        $photo = (string) Str::uuid7();
        $this->postJson('/api/v1/sync/push', ['records' => [
            $this->recordPayload($this->sv, [
                'client_created_at' => '2026-10-02T10:42:00Z',
                'photos' => [['uuid' => $photo, 'is_primary' => true]],
                'form_data' => [
                    'tipo_local' => 'horeca', 'horeca_tipo_atividade' => 'bar', 'horeca_nome' => 'Bar Central',
                    'vidro_dificuldades' => ['espaco', 'frequencia'], 'contentor_capacidade' => '240', 'contentor_numero' => 2,
                ],
            ]),
            $this->recordPayload($this->sv, ['client_created_at' => '2026-10-20T09:00:00Z']),
        ]])->assertOk();
        $this->post("/api/v1/photos/{$photo}/file", ['file' => UploadedFile::fake()->image('1.jpg')], ['Accept' => 'application/json'])->assertOk();
    }

    /** @return array<string, list<list<mixed>>> folha → linhas */
    private function readXlsx(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);
        $out = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $out[$sheet->getName()][] = $row->toArray();
            }
        }
        $reader->close();

        return $out;
    }

    private function export(array $args = []): array
    {
        return app(RecordsExporter::class)->export(new ExportRequest(...$args + ['projects' => collect([$this->sv])]));
    }

    public function test_excel_has_records_photos_and_questions_sheets_with_readable_answers(): void
    {
        $file = $this->export();
        $sheets = $this->readXlsx($file['path']);

        $this->assertSame(['Registos', 'Fotografias', 'Perguntas'], array_keys($sheets));
        $this->assertSame(2, $file['count']);
        $this->assertStringEndsWith('.xlsx', $file['name']);

        [$header, $row] = [$sheets['Registos'][0], $sheets['Registos'][1]];
        $cell = fn (string $col) => $row[array_search($col, $header, true)];

        $this->assertNotContains('project_id', $header, 'Um só projeto: sem colunas de projeto.');
        $this->assertSame('SV-2026-000001', $cell('Código'));
        $this->assertSame('Carlos Neto', $cell('Técnico'));
        $this->assertSame('02/10/2026 11:42', $cell('Data da recolha'), 'Hora de Lisboa (UTC+1).');
        $this->assertSame('HORECA', $cell('Tipo de local'));
        $this->assertSame('Bar Central', $cell('Nome'));
        $this->assertSame('Falta de espaço; Frequência de recolha', $cell('Dificuldades'));
        $this->assertSame('240 L', $cell('Capacidade (L)'));
        $this->assertEquals(2, $cell('Número de contentores'));
        $this->assertEquals(1, $cell('Fotografias'));
        $this->assertStringContainsString('/admin/registos/', $cell('Link no painel'));

        // Pergunta oculta pela condição fica vazia (tipo_local=horeca → "Estabelecimento" visível; vidro não separa)
        $this->assertSame('', $cell('Forma de armazenamento') ?? '');

        $this->assertCount(2, $sheets['Fotografias']);
        $this->assertSame('SV-2026-000001', $sheets['Fotografias'][1][1]);
        $this->assertSame('SV-2026-000001-1', $sheets['Fotografias'][1][2], 'Código da fotografia.');
        $this->assertStringContainsString('/admin/fotos/', $sheets['Fotografias'][1][7]);

        $keys = array_column(array_slice($sheets['Perguntas'], 1), 2);
        $this->assertContains('contentor_capacidade', $keys);
    }

    public function test_codes_mode_uses_internal_values(): void
    {
        $sheets = $this->readXlsx($this->export(['labels' => false])['path']);
        [$header, $row] = [$sheets['Registos'][0], $sheets['Registos'][1]];
        $cell = fn (string $col) => $row[array_search($col, $header, true)];

        $this->assertSame('horeca', $cell('tipo_local'));
        $this->assertSame('espaco; frequencia', $cell('vidro_dificuldades'));
        $this->assertEquals(0, $cell('separa_vidro'));
    }

    public function test_multi_project_export_includes_project_columns(): void
    {
        $faro = $this->saoVicente([$this->carlos], ['name' => 'Faro — HORECA 2026', 'code_prefix' => 'FA']);
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($faro)]])->assertOk();

        $file = app(RecordsExporter::class)->export(new ExportRequest(collect([$this->sv, $faro])));
        $sheets = $this->readXlsx($file['path']);
        $header = $sheets['Registos'][0];

        $this->assertSame(['project_id', 'project_name'], array_slice($header, 0, 2));
        $this->assertSame(3, $file['count']);
        $names = array_unique(array_column(array_slice($sheets['Registos'], 1), 1));
        $this->assertEqualsCanonicalizing([$this->sv->name, 'Faro — HORECA 2026'], $names);
        $this->assertStringStartsWith('geotrack-2-projetos', $file['name']);
    }

    public function test_period_and_technician_filters(): void
    {
        $this->assertSame(1, $this->export(['from' => Carbon::parse('2026-10-10')])['count']);
        $this->assertSame(1, $this->export(['until' => Carbon::parse('2026-10-05')])['count']);
        $this->assertSame(0, $this->export(['userId' => $this->technician()->id])['count']);
    }

    public function test_csv_uses_semicolon_bom_and_photo_links(): void
    {
        $file = $this->export(['format' => 'csv']);
        $raw = file_get_contents($file['path']);

        $this->assertStringStartsWith("\xEF\xBB\xBF", $raw);
        $lines = preg_split('/\r?\n/', trim(substr($raw, 3)));
        $this->assertCount(3, $lines);
        $this->assertStringContainsString('Código;Técnico;', $lines[0]);
        $this->assertStringContainsString('Links das fotografias', $lines[0]);
        $this->assertStringContainsString('/admin/fotos/', $lines[1]);
    }

    public function test_free_text_cannot_become_a_formula(): void
    {
        $this->postJson('/api/v1/sync/push', ['records' => [
            $this->recordPayload($this->sv, ['form_data' => [
                'tipo_local' => 'horeca', 'horeca_tipo_atividade' => 'bar', 'horeca_nome' => '=HYPERLINK("http://x","clique")',
                'contentor_numero' => 3,
            ]]),
        ]])->assertOk();

        // XLSX: o texto fica igual, mas como texto (nenhuma célula de fórmula no ficheiro)
        $xlsx = $this->export()['path'];
        $zip = new \ZipArchive;
        $zip->open($xlsx);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertStringNotContainsString('<f>', $sheetXml);
        $cells = array_merge(...array_slice($this->readXlsx($xlsx)['Registos'], 1));
        $this->assertContains('=HYPERLINK("http://x","clique")', $cells);

        // CSV: apóstrofo à frente do texto livre; números continuam números
        $csv = file_get_contents($this->export(['format' => 'csv'])['path']);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString("'3", $csv);
    }

    public function test_geojson_has_points_with_properties(): void
    {
        $file = $this->export(['format' => 'geojson']);
        $geo = json_decode(file_get_contents($file['path']), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('FeatureCollection', $geo['type']);
        $this->assertCount(2, $geo['features']);
        $f = $geo['features'][0];
        $this->assertSame('Point', $f['geometry']['type']);
        $this->assertEqualsWithDelta(-24.9885456, $f['geometry']['coordinates'][0], 1e-6);
        $this->assertSame('SV-2026-000001', $f['properties']['Código']);
    }

    public function test_export_is_audited(): void
    {
        $this->export(['format' => 'csv']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.exported', 'project_id' => $this->sv->id]);
    }

    public function test_panel_exports_are_queued_notified_downloaded_and_expire(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        Livewire::test(ViewProject::class, ['record' => $this->sv->getRouteKey()])
            ->callAction('export', ['format' => 'xlsx', 'labels' => true])
            ->assertNotified('Exportação adicionada à fila');

        Livewire::test(Exports::class)
            ->assertOk()
            ->callAction('export', ['all_projects' => true, 'format' => 'csv', 'labels' => true]);

        // fila "sync" nos testes: o worker já correu
        $exports = DataExport::orderBy('id')->get();
        $this->assertCount(2, $exports);
        $this->assertSame([DataExport::READY, DataExport::READY], $exports->pluck('status')->all());
        $this->assertSame($this->sv->name, $exports[0]->label);
        $this->assertTrue($exports[0]->isDownloadable());
        $this->assertSame(2, $admin->notifications()->count());
        $this->assertStringContainsString('Exportação pronta', $admin->notifications()->first()->data['title']);

        Livewire::test(Exports::class)->assertSee('Pronto')->assertSee('Descarregar')->assertSee($this->sv->name);

        $this->get($exports[1]->downloadUrl())->assertOk()->assertDownload($exports[1]->file_name);
        $this->assertDatabaseHas('audit_logs', ['action' => 'export.downloaded']);

        // técnico (sem painel) não descarrega
        $this->actingAs($this->technician())->get($exports[1]->downloadUrl())->assertForbidden();

        // ao fim de 7 dias o ficheiro é apagado e a linha fica como histórico
        $this->travel(DataExport::KEEP_DAYS + 1)->days();
        $this->artisan('geotrack:prune-exports')->assertSuccessful();
        $this->assertSame(DataExport::EXPIRED, $exports[0]->fresh()->status);
        Storage::disk('local')->assertMissing($exports[0]->path);
        $this->actingAs($admin)->get($exports[0]->downloadUrl())->assertNotFound();
    }

    public function test_failed_export_is_marked_and_notified(): void
    {
        $admin = $this->admin();
        $export = DataExport::create([
            'user_id' => $admin->id, 'format' => 'csv', 'label' => 'Projeto apagado',
            'params' => ['project_ids' => [999999]],
        ]);

        try {
            RunDataExport::dispatch($export);
        } catch (\RuntimeException) {
            // a fila "sync" volta a lançar a exceção depois de chamar failed()
        }

        $this->assertSame(DataExport::FAILED, $export->fresh()->status);
        $this->assertStringContainsString('falhou', $admin->notifications()->first()->data['title']);
    }

    public function test_photo_link_requires_admin_session(): void
    {
        $photo = Photo::firstOrFail();
        auth()->forgetGuards(); // o setUp autenticou o técnico via Sanctum

        $this->get(route('admin.photo', $photo->uuid))->assertRedirect(route('filament.admin.auth.login'));
        $this->actingAs($this->carlos)->get(route('admin.photo', $photo->uuid))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.photo', $photo->uuid))->assertRedirect();
    }
}
