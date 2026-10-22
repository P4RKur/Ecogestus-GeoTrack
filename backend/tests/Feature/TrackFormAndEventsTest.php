<?php

namespace Tests\Feature;

use App\Enums\FormKind;
use App\Enums\ProjectRole;
use App\Exceptions\ProjectRuleException;
use App\Models\Track;
use App\Services\Projects\ProjectManager;
use App\Services\Tracks\TrackUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

/** Formulário do percurso (opcional) e pausas/descargas (docs/PERCURSOS.md, docs/FORMULARIOS.md). */
class TrackFormAndEventsTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private function manager(): ProjectManager
    {
        return app(ProjectManager::class);
    }

    /** 0–300 s a pé, pausa 300–600 s, a pé 600–900 s, descarga de carro 900–1200 s, a pé até 1500 s. */
    private function trackPayload($project, array $overrides = []): array
    {
        $t0 = strtotime('2026-10-22 09:00:00 UTC');
        $iso = fn (int $s) => gmdate('Y-m-d\TH:i:s\Z', $t0 + $s);
        $points = [];
        $lat = 32.8;
        $lng = -17.04;
        foreach ([[0, 300, 6 / 111_320, 0], [600, 900, 6 / 111_320, 0], [905, 1200, 0, 25 / 93_540], [1205, 1500, 6 / 111_320, 0]] as [$a, $b, $dLat, $dLng]) {
            for ($t = $a; $t <= $b; $t += 5) {
                $points[] = ['t' => $iso($t), 'lat' => $lat, 'lng' => $lng, 'acc' => 5];
                $lat += $dLat;
                $lng += $dLng;
            }
        }

        return $overrides + [
            'uuid' => (string) Str::uuid7(),
            'project_uuid' => $project->uuid,
            'device_id' => 'dev-1',
            'started_at' => $iso(0),
            'ended_at' => $iso(1500),
            'points' => $points,
            'events' => [
                ['type' => 'pause', 'started_at' => $iso(300), 'ended_at' => $iso(600), 'lat' => 32.8, 'lng' => -17.04],
                ['type' => 'unload', 'started_at' => $iso(900), 'ended_at' => $iso(1200), 'lat' => 32.81, 'lng' => -17.04, 'end_lat' => 32.81, 'end_lng' => -17.02],
            ],
        ];
    }

    public function test_project_created_with_track_form_publishes_it_on_activation_and_sends_it_to_the_app(): void
    {
        $ana = $this->admin();
        $joao = $this->technician();
        $p = $this->manager()->create(['name' => 'Recolha', 'code_prefix' => 'RC'], $ana, 'contentores', technicianIds: [$joao->id], trackFormSource: 'circuito');

        $this->assertSame(4, $p->trackFormFields()->count());
        $this->assertGreaterThan(4, $p->formFields()->count()); // os dois formulários não se misturam

        $this->manager()->activate($p, $ana);
        $p->refresh();
        $this->assertSame(1, $p->currentTrackFormVersion->version);
        $this->assertSame(FormKind::Track, $p->currentTrackFormVersion->form);
        $this->assertSame(['viatura', 'circuito', 'equipa', 'observacoes'], array_keys($p->currentTrackFormVersion->fields()));
        $this->assertFalse($this->manager()->canEditForm($p, $ana, FormKind::Track));

        Sanctum::actingAs($joao);
        $res = $this->postJson('/api/v1/sync/pull')->assertOk();
        $this->assertSame($p->currentTrackFormVersion->uuid, $res->json('projects.0.track_form_version_uuid'));
        $this->assertEqualsCanonicalizing(['record', 'track'], array_column($res->json('forms'), 'form'));
    }

    public function test_project_without_track_form_starts_tracks_without_questions(): void
    {
        $ana = $this->admin();
        $p = $this->manager()->create(['name' => 'Recolha', 'code_prefix' => 'RC'], $ana, 'contentores');
        $this->manager()->activate($p, $ana);

        $this->assertNull($p->refresh()->current_track_form_version_id);
        $this->assertFalse($p->hasTrackForm());
    }

    public function test_track_form_can_be_added_later_by_the_owner_only(): void
    {
        $ana = $this->admin();
        $rui = $this->admin();
        $p = $this->manager()->create(['name' => 'Recolha', 'code_prefix' => 'RC'], $ana, 'contentores');
        $this->manager()->activate($p, $ana);
        $p->refresh();

        // ainda sem formulário do percurso: o responsável cria-o sem desbloquear; outro administrador não
        $this->assertTrue($this->manager()->canEditForm($p, $ana, FormKind::Track));
        $this->assertFalse($this->manager()->canEditForm($p, $rui, FormKind::Track));
        $this->assertFalse($this->manager()->canEditForm($p, $ana, FormKind::Record)); // o do registo continua bloqueado
        $this->assertFalse($this->manager()->canPublish($p, $ana, FormKind::Track)); // sem perguntas, nada a publicar

        $p->trackFormFields()->create([
            'form' => FormKind::Track, 'section_key' => 'percurso', 'section_label' => 'Percurso',
            'field_key' => $this->manager()->makeFieldKey($p, 'Matrícula', FormKind::Track),
            'label' => 'Matrícula', 'type' => 'text', 'required' => true, 'order' => 10,
        ]);
        $this->assertTrue($this->manager()->canPublish($p, $ana, FormKind::Track));

        $this->manager()->publishNewVersion($p, $ana, 'Novo formulário do percurso', FormKind::Track);
        $p->refresh();
        $this->assertSame(1, $p->currentTrackFormVersion->version);
        $this->assertFalse($this->manager()->canEditForm($p, $ana, FormKind::Track)); // agora bloqueado como o outro
        $this->assertSame(1, $p->currentFormVersion->version); // o do registo não mudou

        // depois de publicado: só com desbloqueio, e a chave já publicada não pode mudar de tipo
        $this->assertTrue($this->manager()->canUnlockForm($p, $ana, FormKind::Track));
        $this->manager()->unlockForm($p, $ana, FormKind::Track);
        $this->assertTrue($this->manager()->canEditForm($p->refresh(), $ana, FormKind::Track));
        $this->assertTrue($this->manager()->isFieldPublished($p->trackFormFields()->first()));

        $this->expectException(ProjectRuleException::class);
        $this->manager()->publishNewVersion($p, $rui, 'x', FormKind::Track);
    }

    public function test_field_keys_are_unique_per_form(): void
    {
        $ana = $this->admin();
        $p = $this->manager()->create(['name' => 'Recolha', 'code_prefix' => 'RC'], $ana, 'blank');
        $p->formFields()->create(['form' => FormKind::Record, 'section_key' => 's', 'section_label' => 'S',
            'field_key' => 'observacoes', 'label' => 'Observações', 'type' => 'long_text', 'order' => 10]);

        // a mesma chave pode existir no formulário do percurso
        $this->assertSame('observacoes', $this->manager()->makeFieldKey($p, 'Observações', FormKind::Track));
        $this->assertSame('observacoes_2', $this->manager()->makeFieldKey($p, 'Observações', FormKind::Record));
    }

    public function test_track_upload_keeps_answers_pauses_and_unloads(): void
    {
        $ana = $this->admin();
        $joao = $this->technician();
        $p = $this->manager()->create(['name' => 'Recolha', 'code_prefix' => 'RC'], $ana, 'contentores', technicianIds: [$joao->id], trackFormSource: 'circuito');
        $this->manager()->activate($p, $ana);
        $p->refresh();

        Sanctum::actingAs($joao);
        $res = $this->postJson('/api/v1/tracks', $this->trackPayload($p, [
            'form_version' => 1,
            'form_data' => ['viatura' => '12-AB-34', 'observacoes' => 'Circuito norte'],
        ]))->assertOk()->assertJsonPath('status', 'created');

        $track = Track::with('events', 'segments')->firstOrFail();
        $this->assertSame($p->currentTrackFormVersion->id, $track->form_version_id);
        $this->assertSame('12-AB-34', $track->form_data['viatura']);
        $this->assertSame(['pause', 'unload'], $track->events->pluck('type')->all());
        $this->assertEqualsWithDelta(-17.02, $track->events[1]->end_longitude, 0.0001);
        $this->assertSame(['moving', 'pause', 'moving', 'unload', 'moving'], $track->segments->pluck('state')->all());

        $this->assertSame(1, $track->pauses);
        $this->assertSame(300, $track->pause_s);
        $this->assertSame(1, $track->unloads);
        $this->assertEqualsWithDelta(1080, $track->distance_m, 120);
        $this->assertEqualsWithDelta(1475, $track->unload_distance_m, 150);
        $this->assertSame($track->unload_distance_m, $res->json('stats.unload_distance_m'));

        // recalcular (tracks:recompute) respeita as pausas e descargas guardadas
        $track->forceFill(['distance_m' => 0])->save();
        app(TrackUploadService::class)->recompute($track);
        $this->assertEqualsWithDelta(1080, $track->refresh()->distance_m, 120);
    }

    public function test_track_is_never_lost_because_of_the_form_or_messy_events(): void
    {
        $ana = $this->admin();
        $joao = $this->technician();
        $p = $this->manager()->create(['name' => 'Recolha', 'code_prefix' => 'RC'], $ana, 'contentores', trackFormSource: 'circuito');
        $p->members()->attach($joao->id, ['role' => ProjectRole::Technician->value]);
        $this->manager()->activate($p, $ana);

        Sanctum::actingAs($joao);
        $payload = $this->trackPayload($p->refresh(), ['form_version' => 1, 'form_data' => ['observacoes' => 'falta a matrícula']]);
        // pausa esquecida aberta (sem fim) e descarga que começa antes do percurso
        $payload['events'] = [
            ['type' => 'unload', 'started_at' => '2026-10-22T08:00:00Z', 'ended_at' => '2026-10-22T09:01:00Z'],
            ['type' => 'pause', 'started_at' => '2026-10-22T09:20:00Z'],
        ];
        $this->postJson('/api/v1/tracks', $payload)->assertOk()->assertJsonPath('status', 'created');

        $track = Track::with('events')->firstOrFail();
        $this->assertSame('falta a matrícula', $track->form_data['observacoes']); // guardado tal como veio
        $this->assertSame('2026-10-22 09:00:00', $track->events[0]->started_at->utc()->format('Y-m-d H:i:s')); // cortado ao início
        $this->assertSame('2026-10-22 09:25:00', $track->events[1]->ended_at->utc()->format('Y-m-d H:i:s'));   // fechado no fim
    }
}
