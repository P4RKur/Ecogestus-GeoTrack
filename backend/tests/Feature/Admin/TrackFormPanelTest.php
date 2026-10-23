<?php

namespace Tests\Feature\Admin;

use App\Enums\FieldType;
use App\Enums\FormKind;
use App\Filament\Pages\ProjectMap;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Filament\Resources\Projects\RelationManagers\FormFieldsRelationManager;
use App\Filament\Resources\Projects\RelationManagers\TrackFormFieldsRelationManager;
use App\Filament\Resources\Tracks\Pages\ViewTrack;
use App\Models\Project;
use App\Models\Track;
use App\Services\Projects\ProjectManager;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

/** Painel: formulário do percurso e pausas/descargas nos percursos. */
class TrackFormPanelTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    public function test_wizard_can_start_the_track_form_from_a_template(): void
    {
        $this->actingAs($ana = $this->admin());

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Recolha Norte', 'code_prefix' => 'rn',
                'form_source' => 'contentores', 'track_form_source' => 'circuito',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $p = Project::where('name', 'Recolha Norte')->firstOrFail();
        $this->assertSame(['viatura', 'circuito', 'equipa', 'observacoes'], $p->trackFormFields()->pluck('field_key')->all());
        $this->assertGreaterThan(4, $p->formFields()->count());
    }

    public function test_track_form_tab_edits_only_the_track_form(): void
    {
        $this->actingAs($ana = $this->admin());
        $p = app(ProjectManager::class)->create(['name' => 'Recolha', 'code_prefix' => 'RC'], $ana, 'contentores');
        $records = $p->formFields()->count();

        $rm = fn () => Livewire::test(TrackFormFieldsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewProject::class]);
        $rm()->assertOk()->assertSee('Sem formulário do percurso');

        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'Matrícula da viatura', 'type' => FieldType::Text->value, 'section_label' => 'Viatura', 'required' => true,
        ])->assertHasNoFormErrors();

        $field = $p->trackFormFields()->firstOrFail();
        $this->assertSame(FormKind::Track, $field->form);
        $this->assertSame('matricula_da_viatura', $field->field_key);
        $this->assertSame($records, $p->formFields()->count()); // o formulário do registo não mudou

        // cada separador só mostra as suas perguntas
        $rm()->assertCanSeeTableRecords([$field]);
        Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewProject::class])
            ->assertCanNotSeeTableRecords([$field]);
    }

    public function test_active_project_owner_publishes_a_new_track_form_from_the_page(): void
    {
        $this->actingAs($ana = $this->admin());
        $m = app(ProjectManager::class);
        $p = $m->create(['name' => 'Recolha', 'code_prefix' => 'RC'], $ana, 'contentores');
        $m->activate($p, $ana);

        $page = Livewire::test(ViewProject::class, ['record' => $p->getRouteKey()])
            ->assertSee('Sem formulário: os percursos começam logo')
            ->assertActionHidden('publishTrackForm'); // ainda sem perguntas

        $p->trackFormFields()->create(['form' => FormKind::Track, 'section_key' => 'v', 'section_label' => 'Viatura',
            'field_key' => 'matricula', 'label' => 'Matrícula', 'type' => 'text', 'required' => true, 'order' => 10]);

        Livewire::test(ViewProject::class, ['record' => $p->getRouteKey()])
            ->assertActionVisible('publishTrackForm')
            ->callAction('publishTrackForm', ['reason' => 'Novo formulário do percurso']);

        $this->assertSame(1, $p->refresh()->currentTrackFormVersion->version);
    }

    public function test_track_page_and_map_show_answers_pauses_and_unloads(): void
    {
        $ana = $this->admin();
        $joao = $this->technician(['name' => 'João Silva']);
        $m = app(ProjectManager::class);
        $p = $m->create(['name' => 'Recolha', 'code_prefix' => 'RC'], $ana, 'contentores', technicianIds: [$joao->id], trackFormSource: 'circuito');
        $m->activate($p, $ana);

        $t0 = strtotime('2026-10-22 09:00:00 UTC');
        $iso = fn (int $s) => gmdate('Y-m-d\TH:i:s\Z', $t0 + $s);
        $points = [];
        $lat = 32.8;
        $lng = -17.04;
        foreach ([[0, 300, 6 / 111_320, 0], [600, 900, 6 / 111_320, 0], [905, 1200, 0, 25 / 93_540], [1205, 1500, 6 / 111_320, 0]] as [$a, $b, $dLat, $dLng]) {
            for ($s = $a; $s <= $b; $s += 5) {
                $points[] = ['t' => $iso($s), 'lat' => $lat, 'lng' => $lng, 'acc' => 5];
                $lat += $dLat;
                $lng += $dLng;
            }
        }
        Sanctum::actingAs($joao);
        $this->postJson('/api/v1/tracks', [
            'uuid' => (string) Str::uuid7(), 'project_uuid' => $p->uuid, 'started_at' => $iso(0), 'ended_at' => $iso(1500),
            'points' => $points, 'form_version' => 1, 'form_data' => ['viatura' => '12-AB-34'],
            'events' => [
                ['type' => 'pause', 'started_at' => $iso(300), 'ended_at' => $iso(600), 'lat' => 32.8, 'lng' => -17.04],
                ['type' => 'unload', 'started_at' => $iso(900), 'ended_at' => $iso(1200), 'lat' => 32.81, 'lng' => -17.04],
            ],
        ])->assertOk();
        $track = Track::firstOrFail();

        $this->actingAs($ana);
        Livewire::test(ViewTrack::class, ['record' => $track->getRouteKey()])
            ->assertOk()
            ->assertSee('Formulário do percurso')
            ->assertSee('Matrícula da viatura')
            ->assertSee('12-AB-34')
            ->assertSee('Pausa')
            ->assertSee('Descarga')
            ->assertSee('Distância das descargas')
            ->assertSee('trajeto da descarga');

        // o circuito no mapa parte-se nas pausas e descargas; a descarga vai à parte
        $parts = $track->routeParts();
        $this->assertCount(3, $parts['circuit']);
        $this->assertCount(1, $parts['unloads']);
        $this->assertCount(1, $parts['pauses']);
        $this->assertStringStartsWith('Descarga 10:15–10:20', $parts['unloads'][0]['label']); // hora de Lisboa

        $map = Livewire::test(ProjectMap::class)->set('project', $p->uuid)->set('showTracks', true)->instance()->tracks();
        $this->assertCount(3, $map[0]['circuit']);
        $this->assertCount(1, $map[0]['unloads']);
        $this->assertCount(1, $map[0]['pauses']);
    }
}
