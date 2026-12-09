<?php

namespace Tests\Feature;

use App\Models\Photo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class PhotoUploadTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_photo_upload_after_record_push(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);

        $file = UploadedFile::fake()->image('1.jpg', 800, 600);
        $sha = hash_file('sha256', $file->getRealPath());
        $photoUuid = (string) Str::uuid7();
        $payload = $this->recordPayload($project, ['photos' => [['uuid' => $photoUuid, 'sha256' => $sha, 'is_primary' => true]]]);

        $this->postJson('/api/v1/sync/push', ['records' => [$payload]]);

        $this->post("/api/v1/photos/{$photoUuid}/file", ['file' => $file], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('status', 'uploaded');

        $photo = Photo::where('uuid', $photoUuid)->firstOrFail();
        $this->assertNotNull($photo->uploaded_at);
        $this->assertStringStartsWith("projects/{$project->uuid}/records/{$payload['uuid']}/", $photo->storage_key);
        Storage::disk('local')->assertExists($photo->storage_key);

        // Reenvio idempotente
        $this->post("/api/v1/photos/{$photoUuid}/file", ['file' => $file], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('status', 'unchanged');

        // O push seguinte já não pede esta foto
        $this->postJson('/api/v1/sync/push', ['records' => [$payload]])
            ->assertJsonCount(0, 'results.0.photos_to_upload');
    }

    public function test_photo_of_a_record_deleted_in_the_panel_is_still_stored(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $photoUuid = (string) Str::uuid7();
        $payload = $this->recordPayload($project, ['photos' => [['uuid' => $photoUuid]]]);
        $this->postJson('/api/v1/sync/push', ['records' => [$payload]])->assertOk();

        \App\Models\Record::where('uuid', $payload['uuid'])->firstOrFail()->delete(); // apagado no painel

        $this->post("/api/v1/photos/{$photoUuid}/file", ['file' => UploadedFile::fake()->image('1.jpg')], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('status', 'uploaded');
        $this->assertNotNull(Photo::withTrashed()->where('uuid', $photoUuid)->value('uploaded_at'));
    }

    public function test_photo_for_unknown_record_returns_409(): void
    {
        Sanctum::actingAs($this->technician());

        $this->post('/api/v1/photos/'.Str::uuid7().'/file', ['file' => UploadedFile::fake()->image('x.jpg')],
            ['Accept' => 'application/json'])->assertStatus(409);
    }

    public function test_checksum_mismatch_is_rejected(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $photoUuid = (string) Str::uuid7();

        $this->postJson('/api/v1/sync/push', ['records' => [
            $this->recordPayload($project, ['photos' => [['uuid' => $photoUuid, 'sha256' => str_repeat('a', 64)]]]),
        ]]);

        $this->post("/api/v1/photos/{$photoUuid}/file", ['file' => UploadedFile::fake()->image('x.jpg')],
            ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_other_technician_cannot_upload_to_my_record(): void
    {
        [$carlos, $joao] = [$this->technician(), $this->technician()];
        $project = $this->saoVicente([$carlos, $joao]);
        $photoUuid = (string) Str::uuid7();

        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($project, ['photos' => [['uuid' => $photoUuid]]])]]);

        Sanctum::actingAs($joao);
        $this->post("/api/v1/photos/{$photoUuid}/file", ['file' => UploadedFile::fake()->image('x.jpg')],
            ['Accept' => 'application/json'])->assertForbidden();
    }
}
