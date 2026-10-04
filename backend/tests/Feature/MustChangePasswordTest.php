<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\Auth\EditPassword;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class MustChangePasswordTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    public function test_account_created_by_an_admin_must_change_password(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ManageUsers::class)->callAction('create', [
            'name' => 'Nuno Tomás', 'email' => 'nuno@example.test', 'role' => UserRole::Technician->value,
            'is_active' => true, 'password' => 'dada-pelo-admin',
        ])->assertHasNoFormErrors();

        $this->assertTrue(User::where('email', 'nuno@example.test')->first()->must_change_password);
    }

    public function test_admin_resetting_someone_elses_password_forces_change_and_ends_app_sessions(): void
    {
        $admin = $this->admin();
        $nuno = $this->technician();
        $nuno->createToken('device:telemovel', ['sync']);
        $this->actingAs($admin);

        // só mudar o nome não obriga a nada
        Livewire::test(ManageUsers::class)->callAction(TestAction::make('edit')->table($nuno), ['name' => 'Nuno T.'])
            ->assertHasNoFormErrors();
        $this->assertFalse($nuno->fresh()->must_change_password);
        $this->assertSame(1, $nuno->tokens()->count());

        Livewire::test(ManageUsers::class)->callAction(TestAction::make('edit')->table($nuno), ['password' => 'nova-do-admin'])
            ->assertHasNoFormErrors();
        $this->assertTrue($nuno->fresh()->must_change_password);
        $this->assertSame(0, $nuno->tokens()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.password_reset']);

        // a própria palavra-passe, mudada na Equipa, não obriga
        Livewire::test(ManageUsers::class)->callAction(TestAction::make('edit')->table($admin), ['password' => 'a-minha-propria'])
            ->assertHasNoFormErrors();
        $this->assertFalse($admin->fresh()->must_change_password);
    }

    public function test_panel_only_allows_the_password_page_until_it_is_changed(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'password' => 'dada-pelo-admin', 'must_change_password' => true]);
        $this->actingAs($admin);

        $this->get('/admin')->assertRedirect(EditPassword::getUrl());
        $this->get('/admin/projetos')->assertRedirect(EditPassword::getUrl());
        $this->get(EditPassword::getUrl())->assertOk()->assertSee('defina uma palavra-passe só sua');

        // igual à atual: recusada
        Livewire::test(EditPassword::class)
            ->fillForm(['password' => 'dada-pelo-admin', 'passwordConfirmation' => 'dada-pelo-admin', 'currentPassword' => 'dada-pelo-admin'])
            ->call('save')
            ->assertHasFormErrors(['password']);

        Livewire::test(EditPassword::class)
            ->fillForm(['password' => 'so-minha-123', 'passwordConfirmation' => 'so-minha-123', 'currentPassword' => 'dada-pelo-admin'])
            ->call('save')
            ->assertHasNoFormErrors();

        $admin->refresh();
        $this->assertFalse($admin->must_change_password);
        $this->assertTrue(Hash::check('so-minha-123', $admin->password));

        // sessão nova (no browser, a página renova-a ao gravar): o painel já abre
        $this->flushSession();
        $this->actingAs($admin->fresh())->get('/admin')->assertOk();
    }

    public function test_app_login_reports_it_and_the_password_can_be_changed_while_sync_keeps_working(): void
    {
        $nuno = $this->technician(['email' => 'nuno@example.test', 'password' => 'dada-pelo-admin', 'must_change_password' => true]);
        $project = $this->saoVicente([$nuno]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'nuno@example.test', 'password' => 'dada-pelo-admin', 'device_name' => 'Galaxy', 'device_id' => 'd1',
        ])->assertOk()->assertJsonPath('user.must_change_password', true);

        Sanctum::actingAs($nuno->fresh());
        // os dados do telemóvel continuam a sincronizar
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($project)]])->assertOk();

        $this->postJson('/api/v1/auth/password', ['current_password' => 'errada', 'password' => 'so-minha-123', 'password_confirmation' => 'so-minha-123'])
            ->assertStatus(422)->assertJsonValidationErrors('current_password');
        $this->postJson('/api/v1/auth/password', ['current_password' => 'dada-pelo-admin', 'password' => 'dada-pelo-admin', 'password_confirmation' => 'dada-pelo-admin'])
            ->assertStatus(422)->assertJsonValidationErrors('password');
        $this->postJson('/api/v1/auth/password', ['current_password' => 'dada-pelo-admin', 'password' => 'curta', 'password_confirmation' => 'curta'])
            ->assertStatus(422);

        $this->postJson('/api/v1/auth/password', ['current_password' => 'dada-pelo-admin', 'password' => 'so-minha-123', 'password_confirmation' => 'so-minha-123'])
            ->assertOk()->assertJsonPath('data.must_change_password', false);

        $this->assertFalse($nuno->fresh()->must_change_password);
        $this->assertTrue(Hash::check('so-minha-123', $nuno->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.password_changed']);
    }
}
