<?php

namespace Tests\Feature;

use App\Models\Photo;
use App\Models\Record;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

/** Código de cada fotografia: código do registo + número pela hora em que foi tirada (SV-2026-000001-1, -2…). */
class PhotoCodeTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private function photo(string $captured, int $position): array
    {
        return ['uuid' => (string) Str::uuid7(), 'position' => $position, 'captured_at' => $captured];
    }

    public function test_photos_are_numbered_by_time_taken_and_numbers_never_change(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);

        // posição no registo ≠ hora: a foto da posição 0 foi tirada depois
        $late = $this->photo('2026-10-02T10:05:00Z', 0);
        $early = $this->photo('2026-10-02T10:01:00Z', 1);
        $payload = $this->recordPayload($project, ['photos' => [$late, $early]]);

        $response = $this->postJson('/api/v1/sync/push', ['records' => [$payload]])->assertOk();
        $response->assertJsonPath("results.0.photo_numbers.{$early['uuid']}", 1)
            ->assertJsonPath("results.0.photo_numbers.{$late['uuid']}", 2);

        $code = fn (array $p) => Photo::where('uuid', $p['uuid'])->first()->code();
        $this->assertSame(['SV-2026-000001-1', 'SV-2026-000001-2'], [$code($early), $code($late)]);

        // apagar a primeira e acrescentar outra mais antiga: as outras não mudam, a nova fica com o 3
        $older = $this->photo('2026-10-02T09:00:00Z', 2);
        $payload['photos'] = [$late, $older];
        $payload['deleted_photos'] = [$early['uuid']];
        $payload['base_version'] = 1;
        $payload['client_updated_at'] = '2026-10-02T11:00:00Z';
        $this->postJson('/api/v1/sync/push', ['records' => [$payload]])->assertOk();

        $this->assertSame('SV-2026-000001-2', $code($late));
        $this->assertSame('SV-2026-000001-3', $code($older));
        $this->assertSame(1, Photo::withTrashed()->where('uuid', $early['uuid'])->value('number'));

        // a app recebe o número e o código de cada foto ao descarregar
        $this->postJson('/api/v1/sync/pull')->assertOk()
            ->assertJsonFragment(['uuid' => $late['uuid'], 'number' => 2, 'code' => 'SV-2026-000001-2']);
    }

    public function test_migration_numbers_existing_photos_by_time_without_changing_anything_else(): void
    {
        $project = $this->saoVicente();
        $record = Record::create([
            'uuid' => (string) Str::uuid7(), 'project_id' => $project->id, 'user_id' => $this->technician()->id,
            'code' => 'SV-2026-000040', 'form_version_id' => $project->current_form_version_id,
            'client_created_at' => '2026-10-06 09:00:00',
        ]);
        $make = fn (?string $captured, int $position) => Photo::create([
            'uuid' => (string) Str::uuid7(), 'project_id' => $project->id, 'record_id' => $record->id,
            'position' => $position, 'captured_at' => $captured,
        ]);
        $b = $make('2026-10-06 09:10:00', 0);
        $a = $make('2026-10-06 09:05:00', 1);
        $c = $make(null, 2); // sem hora: conta a de chegada ao servidor (a mais recente)
        Photo::query()->toBase()->update(['number' => null]); // como antes da migração
        $before = DB::table('photos')->orderBy('id')->get()->map(fn ($r) => collect($r)->except(['number', 'sync_seq']))->all(); // sync_seq: contador de sincronização (trigger)
        $epoch = $project->fresh()->sync_epoch;

        $migration = require database_path('migrations/2026_12_10_090000_add_number_to_photos.php');
        $migration->down();
        $migration->up();

        $this->assertSame(['SV-2026-000040-1', 'SV-2026-000040-2', 'SV-2026-000040-3'],
            [$a->fresh()->code(), $b->fresh()->code(), $c->fresh()->code()]);
        $after = DB::table('photos')->orderBy('id')->get()->map(fn ($r) => collect($r)->except(['number', 'sync_seq']))->all(); // sync_seq: contador de sincronização (trigger)
        $this->assertEquals($before, $after, 'Nada além do número muda nas fotos.');
        $this->assertSame($epoch + 1, $project->fresh()->sync_epoch, 'As apps voltam a descarregar o projeto.');
    }

    public function test_downloaded_file_is_named_after_the_photo_code(): void
    {
        Storage::fake(config('geotrack.photos_disk'));
        $this->actingAs($this->admin()->fresh()); // fresh: atributos por omissão da base de dados
        $project = $this->saoVicente();
        $record = Record::create([
            'uuid' => (string) Str::uuid7(), 'project_id' => $project->id, 'user_id' => $this->technician()->id,
            'code' => 'SV-2026-000007', 'form_version_id' => $project->current_form_version_id,
            'client_created_at' => '2026-10-06 09:00:00',
        ]);
        $photo = Photo::create([
            'uuid' => $uuid = (string) Str::uuid7(), 'project_id' => $project->id, 'record_id' => $record->id,
            'storage_key' => $key = Photo::storageKeyFor($project, $record, $uuid), 'uploaded_at' => now(),
            'mime_type' => 'image/jpeg',
        ]);
        Photo::disk()->put($key, 'jpeg');
        Photo::assignNumbers($record);
        $photo->refresh();

        $this->get($photo->stableUrl(download: true))->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=SV-2026-000007-1.jpg');
        // a página do registo mostra o código e o botão de descarregar (com fotos já recebidas)
        $this->get(\App\Filament\Resources\Records\RecordResource::getUrl('view', ['record' => $record]))
            ->assertOk()->assertSee('SV-2026-000007-1')->assertSee('Descarregar');

        $this->get($photo->stableUrl())->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename=SV-2026-000007-1.jpg');
    }
}
