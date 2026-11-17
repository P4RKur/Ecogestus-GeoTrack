<?php

namespace Tests\Feature;

use App\Models\Photo;
use App\Models\Record;
use App\Services\Projects\ProjectManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class MoveRecordsTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    public function test_moves_records_with_new_codes_photos_and_audit(): void
    {
        $nuno = $this->technician(['name' => 'Nuno']);
        $from = $this->saoVicente([$nuno]);
        $to = $this->saoVicente([$nuno], ['name' => 'Destino', 'code_prefix' => 'DE']);
        Sanctum::actingAs($nuno);
        $photo = (string) Str::uuid7();
        $a = $this->recordPayload($from, ['photos' => [['uuid' => $photo]]]);
        $b = $this->recordPayload($from);
        $c = $this->recordPayload($from);
        $this->postJson('/api/v1/sync/push', ['records' => [$a, $b, $c]])->assertOk();
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($to)]])->assertOk(); // DE-…-000001 já usado

        $codes = Record::where('project_id', $from->id)->orderBy('code')->limit(2)->pluck('code')->all();

        $this->artisan('geotrack:move-records', ['from' => $from->id, 'to' => $to->uuid, 'codes' => $codes, '--dry-run' => true])
            ->assertSuccessful();
        $this->assertSame(3, Record::where('project_id', $from->id)->count());

        $this->artisan('geotrack:move-records', ['from' => $from->id, 'to' => $to->id, 'codes' => $codes])->assertSuccessful();

        $moved = Record::whereIn('uuid', [$a['uuid'], $b['uuid']])->get();
        $this->assertTrue($moved->every(fn ($r) => $r->project_id === $to->id && $r->form_version_id === $to->current_form_version_id));
        $this->assertEqualsCanonicalizing(['DE-2026-000002', 'DE-2026-000003'], $moved->pluck('code')->all());
        $this->assertSame(1, Record::where('project_id', $from->id)->count());
        $this->assertSame($to->id, Photo::where('uuid', $photo)->value('project_id'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'record.moved']);

        // a app de um membro do destino recebe-os no pull do novo projeto
        $this->postJson('/api/v1/sync/pull')->assertOk()->assertJsonFragment(['code' => 'DE-2026-000002']);
    }

    public function test_refuses_when_form_differs_or_author_is_not_a_member(): void
    {
        $ana = $this->admin();
        $nuno = $this->technician(['name' => 'Nuno']);
        $from = $this->saoVicente([$nuno]);
        Sanctum::actingAs($nuno);
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($from)]])->assertOk();
        $code = Record::value('code');

        // formulário diferente
        $other = app(ProjectManager::class)->create(['name' => 'Outro', 'code_prefix' => 'OT'], $ana, 'blank');
        $other->formFields()->create(['form' => 'record', 'section_key' => 's', 'section_label' => 'S', 'field_key' => 'x',
            'label' => 'X', 'type' => 'text', 'order' => 10]);
        app(ProjectManager::class)->activate($other, $ana);
        $this->artisan('geotrack:move-records', ['from' => $from->id, 'to' => $other->id, 'codes' => [$code]])
            ->expectsOutputToContain('Formulário diferente')->assertFailed();

        // mesmo formulário, mas o autor não é da equipa do destino
        $to = $this->saoVicente([], ['name' => 'Destino', 'code_prefix' => 'DE']);
        $this->artisan('geotrack:move-records', ['from' => $from->id, 'to' => $to->id, 'codes' => [$code]])
            ->expectsOutputToContain('--add-members')->assertFailed();
        $this->assertSame($from->id, Record::value('project_id'));

        $this->artisan('geotrack:move-records', ['from' => $from->id, 'to' => $to->id, 'codes' => [$code], '--add-members' => true])
            ->assertSuccessful();
        $this->assertTrue($to->members()->whereKey($nuno->id)->exists());
        $this->assertSame($to->id, Record::value('project_id'));

        // código inexistente
        $this->artisan('geotrack:move-records', ['from' => $from->id, 'to' => $to->id, 'codes' => ['SV-2026-999999']])
            ->expectsOutputToContain('SV-2026-999999')->assertFailed();
    }
}
