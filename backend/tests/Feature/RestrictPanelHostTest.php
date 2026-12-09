<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestrictPanelHostTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_open_everywhere_by_default(): void
    {
        config(['geotrack.panel_hosts' => '']); // independente do .env de desenvolvimento
        $this->get('http://exemplo.trycloudflare.com/admin/login')->assertOk();
    }

    public function test_panel_only_on_allowed_hosts_but_api_stays_open(): void
    {
        config(['geotrack.panel_hosts' => 'localhost,127.0.0.1']);

        $this->get('http://localhost/admin/login')->assertOk();
        $this->get('http://exemplo.trycloudflare.com/admin/login')->assertNotFound();
        $this->get('http://exemplo.trycloudflare.com/api/v1/ping')->assertOk();
    }

    public function test_forged_forwarded_host_does_not_open_the_panel(): void
    {
        config(['geotrack.panel_hosts' => 'localhost']);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeader('X-Forwarded-Host', 'localhost')
            ->get('http://exemplo.trycloudflare.com/admin/login')
            ->assertNotFound();
    }
}
