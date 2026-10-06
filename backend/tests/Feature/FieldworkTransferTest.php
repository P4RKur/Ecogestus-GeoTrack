<?php

namespace Tests\Feature;

use App\Models\Photo;
use App\Models\Record;
use App\Models\Track;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

/** geotrack:export-fieldwork num servidor → geotrack:import-fieldwork noutro. */
class FieldworkTransferTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    public function test_day_of_fieldwork_moves_to_another_project_with_photos_and_tracks(): void
    {
        Storage::fake('local');
        $nuno = $this->technician();
        $source = $this->saoVicente([$nuno]);
        Sanctum::actingAs($nuno);

        // dia 6: um registo com fotografia e um percurso; dia 2: um registo que não deve ir
        $file = UploadedFile::fake()->image('1.jpg', 400, 300);
        $photoUuid = (string) Str::uuid7();
        $day6 = $this->recordPayload($source, [
            'client_created_at' => '2026-10-06T09:30:00+01:00',
            'photos' => [['uuid' => $photoUuid, 'sha256' => hash_file('sha256', $file->getRealPath()), 'is_primary' => true]],
        ]);
        $this->postJson('/api/v1/sync/push', ['records' => [$day6, $this->recordPayload($source)]])->assertOk();
        $this->post("/api/v1/photos/{$photoUuid}/file", ['file' => $file], ['Accept' => 'application/json'])->assertOk();
        $this->postJson('/api/v1/tracks', [
            'uuid' => $trackUuid = (string) Str::uuid7(), 'project_uuid' => $source->uuid, 'device_id' => 'dev-1',
            'started_at' => '2026-10-06T08:00:00Z', 'ended_at' => '2026-10-06T08:02:00Z',
            'points' => collect(range(0, 12))->map(fn ($i) => [
                't' => '2026-10-06T08:'.str_pad((string) intdiv($i * 10, 60), 2, '0', STR_PAD_LEFT).':'.str_pad((string) ($i * 10 % 60), 2, '0', STR_PAD_LEFT).'Z',
                'lat' => 32.80 + $i * 0.0001, 'lng' => -17.04, 'acc' => 5,
            ])->all(),
        ])->assertOk();

        $bundle = tempnam(sys_get_temp_dir(), 'gtfw');
        $this->artisan('geotrack:export-fieldwork', ['project' => $source->id, 'file' => $bundle, '--date' => '2026-10-06'])
            ->assertSuccessful();

        // o outro servidor não tem nada disto
        $sourceCode = Record::where('uuid', $day6['uuid'])->value('code');
        Photo::query()->forceDelete();
        Record::query()->forceDelete();
        Track::query()->delete();

        $target = $this->saoVicente([$nuno], ['name' => 'Produção', 'code_prefix' => 'SV']);

        $this->artisan('geotrack:import-fieldwork', ['source' => $bundle, 'project' => $target->uuid, '--dry-run' => true])
            ->assertSuccessful();
        $this->assertSame(0, Record::count());

        $this->artisan('geotrack:import-fieldwork', ['source' => $bundle, 'project' => $target->id])->assertSuccessful();

        $record = Record::where('uuid', $day6['uuid'])->firstOrFail();
        $this->assertSame(1, Record::count());
        $this->assertSame($target->id, $record->project_id);
        $this->assertSame($nuno->id, $record->user_id);
        $this->assertSame($target->currentFormVersion->id, $record->form_version_id);
        $this->assertNotNull($sourceCode);
        $photo = Photo::where('uuid', $photoUuid)->firstOrFail();
        $this->assertNotNull($photo->uploaded_at);
        Storage::disk('local')->assertExists($photo->storage_key);
        $this->assertStringContainsString($target->uuid, $photo->storage_key);
        $track = Track::where('uuid', $trackUuid)->firstOrFail();
        $this->assertSame($target->id, $track->project_id);
        $this->assertSame(13, $track->points()->count());

        // correr outra vez não duplica nada
        $this->artisan('geotrack:import-fieldwork', ['source' => $bundle, 'project' => $target->id])->assertSuccessful();
        $this->assertSame(1, Record::count());
        $this->assertSame(1, Track::count());
        $this->assertSame(1, Photo::count());

        @unlink($bundle);
    }

    public function test_technician_with_different_email_is_mapped_with_user_option(): void
    {
        Storage::fake('local');
        $teste = $this->technician(['email' => 'nuno.teste@example.com', 'name' => 'Nuno T.']);
        $source = $this->saoVicente([$teste]);
        Sanctum::actingAs($teste);
        $payload = $this->recordPayload($source);
        $this->postJson('/api/v1/sync/push', ['records' => [$payload]])->assertOk();

        $bundle = tempnam(sys_get_temp_dir(), 'gtfw');
        $this->artisan('geotrack:export-fieldwork', ['project' => $source->id, 'file' => $bundle])->assertSuccessful();
        Record::query()->forceDelete();
        $teste->update(['email' => 'so-existe-no-teste@example.com']); // o servidor de destino não tem esta conta

        $producao = $this->technician(['email' => 'nuno.tomas@example.com', 'name' => 'Nuno Tomás']);
        $target = $this->saoVicente([$producao], ['name' => 'Produção']);

        $this->artisan('geotrack:import-fieldwork', ['source' => $bundle, 'project' => $target->id])
            ->expectsOutputToContain('--user=')
            ->assertFailed();
        $this->assertSame(0, Record::count());

        $this->artisan('geotrack:import-fieldwork', ['source' => $bundle, 'project' => $target->id,
            '--user' => ['Nuno.Teste@example.com=nuno.tomas@example.com']])->assertSuccessful();

        $this->assertSame($producao->id, Record::where('uuid', $payload['uuid'])->value('user_id'));
        @unlink($bundle);
    }

    public function test_import_refuses_when_technician_account_is_missing(): void
    {
        $bundle = tempnam(sys_get_temp_dir(), 'gtfw');
        file_put_contents($bundle, json_encode([
            'format' => 'geotrack-fieldwork-1', 'source' => ['project' => 'Teste'],
            'records' => [['user_email' => 'ninguem@example.com']], 'tracks' => [],
        ]));
        $target = $this->saoVicente();

        $this->artisan('geotrack:import-fieldwork', ['source' => $bundle, 'project' => $target->id])
            ->expectsOutputToContain('ninguem@example.com')
            ->assertFailed();

        @unlink($bundle);
    }
}
