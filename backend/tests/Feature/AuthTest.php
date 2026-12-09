<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    public function test_login_returns_device_token(): void
    {
        $user = $this->technician(['email' => 'carlos@geotrack.test']);

        $res = $this->postJson('/api/v1/auth/login', [
            'email' => 'carlos@geotrack.test', 'password' => 'password',
            'device_name' => 'Samsung A54', 'device_id' => 'dev-1',
        ])->assertOk()->assertJsonPath('user.uuid', $user->uuid);

        $this->withToken($res->json('token'))->getJson('/api/v1/me')->assertOk();
    }

    public function test_relogin_on_same_device_replaces_token(): void
    {
        $user = $this->technician(['email' => 'carlos@geotrack.test']);
        $body = ['email' => 'carlos@geotrack.test', 'password' => 'password', 'device_name' => 'A', 'device_id' => 'dev-1'];

        $this->postJson('/api/v1/auth/login', $body)->assertOk();
        $this->postJson('/api/v1/auth/login', $body)->assertOk();

        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->technician(['email' => 'carlos@geotrack.test']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'carlos@geotrack.test', 'password' => 'nope', 'device_name' => 'A', 'device_id' => 'd',
        ])->assertUnprocessable();
    }

    public function test_token_expires_after_idle_days_but_use_renews_it(): void
    {
        $user = $this->technician();
        $token = $user->createToken('device:x');

        $this->travel(89)->days();
        $this->withToken($token->plainTextToken)->getJson('/api/v1/me')->assertOk(); // renova

        $this->travel(89)->days();
        $this->withToken($token->plainTextToken)->getJson('/api/v1/me')->assertOk();

        $this->travel(91)->days();
        $this->app['auth']->forgetGuards();
        $this->withToken($token->plainTextToken)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_changing_password_in_the_app_keeps_this_device_and_ends_the_others(): void
    {
        $user = $this->technician();
        $here = $user->createToken('device:here')->plainTextToken;
        $user->createToken('device:other');

        $this->withToken($here)->postJson('/api/v1/auth/password', [
            'current_password' => 'password', 'password' => 'nova-palavra-123', 'password_confirmation' => 'nova-palavra-123',
        ])->assertOk();

        $this->assertSame(['device:here'], $user->tokens()->pluck('name')->all());
    }

    public function test_password_changed_elsewhere_ends_all_app_sessions(): void
    {
        $user = $this->technician();
        $user->createToken('device:a');
        $user->createToken('device:b');

        $user->update(['password' => 'reposta-por-email-1']); // ex.: recuperação por email

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_deactivating_ends_every_session(): void
    {
        $user = $this->technician();
        $user->createToken('device:a');
        $user->createToken('device:b');

        $user->update(['is_active' => false]);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_failed_login_is_audited(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'ninguem@geotrack.test', 'password' => 'x', 'device_name' => 'A', 'device_id' => 'd',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login_failed']);
    }

    public function test_deactivated_user_loses_access(): void
    {
        $user = $this->technician();
        $token = $user->createToken('device:x')->plainTextToken;
        $user->update(['is_active' => false]);

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertSame(0, $user->tokens()->count());
    }
}
