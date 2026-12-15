<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\Photo;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

/** Correções da revisão final: limites de pedidos, fotos visíveis ao Leitor e contas de administrador. */
class HardeningTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    public function test_sync_is_rate_limited_per_user(): void
    {
        Sanctum::actingAs($this->technician());

        for ($i = 0; $i < 120; $i++) {
            $this->postJson('/api/v1/sync/pull')->assertOk();
        }
        $this->postJson('/api/v1/sync/pull')->assertStatus(429);

        // outro utilizador não é afetado
        Sanctum::actingAs($this->technician());
        $this->postJson('/api/v1/sync/pull')->assertOk();
    }

    public function test_photo_url_follows_the_same_visibility_as_the_sync(): void
    {
        Storage::fake('local');
        $ana = $this->technician();
        $rui = $this->technician();
        $leitor = $this->technician();
        $gestor = $this->technician();
        $project = $this->saoVicente([$ana, $rui], ['settings' => ['technicians_see_all_records' => false]]);
        $project->members()->attach($leitor->id, ['role' => ProjectRole::Viewer->value]);
        $project->members()->attach($gestor->id, ['role' => ProjectRole::Manager->value]);

        Sanctum::actingAs($ana);
        $photoUuid = (string) Str::uuid7();
        $file = UploadedFile::fake()->image('1.jpg', 400, 300);
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($project, [
            'photos' => [['uuid' => $photoUuid, 'sha256' => hash_file('sha256', $file->getRealPath()), 'is_primary' => true]],
        ])]])->assertOk();
        $this->post("/api/v1/photos/{$photoUuid}/file", ['file' => $file], ['Accept' => 'application/json'])->assertOk();

        $url = "/api/v1/photos/{$photoUuid}/url";
        $this->getJson($url)->assertOk(); // a autora

        Sanctum::actingAs($gestor);
        $this->getJson($url)->assertOk();
        Sanctum::actingAs($this->admin());
        $this->getJson($url)->assertOk();

        Sanctum::actingAs($rui);
        $this->getJson($url)->assertForbidden();
        Sanctum::actingAs($leitor);
        $this->getJson($url)->assertForbidden();
        Sanctum::actingAs($this->technician()); // fora do projeto
        $this->getJson($url)->assertForbidden();

        // com "técnicos veem os registos de toda a equipa" ligado, a equipa vê
        $project->update(['settings' => ['technicians_see_all_records' => true]]);
        Sanctum::actingAs($rui);
        $this->getJson($url)->assertOk();
        Sanctum::actingAs($leitor);
        $this->getJson($url)->assertOk();
        $this->assertSame(1, Photo::count());
    }

    public function test_admin_cannot_demote_or_deactivate_themself_or_the_last_admin(): void
    {
        $me = $this->admin();
        $this->actingAs($me);

        $this->assertNotNull(UserResource::adminLock($me)); // a própria conta
        $other = $this->admin();
        $this->assertNull(UserResource::adminLock($other)); // há outro admin ativo (eu)
        $tech = $this->technician();
        $this->assertNull(UserResource::adminLock($tech));

        // o único administrador ativo (vista de outra pessoa) fica bloqueado
        $other->update(['is_active' => false]);
        $this->actingAs($other);
        $this->assertStringContainsString('único administrador', UserResource::adminLock($me));

        // tentar gravar a própria conta como técnico e desativada: os campos bloqueados não mudam
        $this->actingAs($me);
        Livewire::test(ManageUsers::class)
            ->callAction(TestAction::make('edit')->table($me), ['role' => UserRole::Technician->value, 'is_active' => false, 'name' => 'Novo nome'])
            ->assertHasNoActionErrors();
        $me->refresh();
        $this->assertSame('Novo nome', $me->name);
        $this->assertTrue($me->isAdmin());
        $this->assertTrue($me->is_active);
    }
}
