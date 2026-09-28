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

    public function test_deactivated_user_loses_access(): void
    {
        $user = $this->technician();
        $token = $user->createToken('device:x')->plainTextToken;
        $user->update(['is_active' => false]);

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertSame(0, $user->tokens()->count());
    }
}
