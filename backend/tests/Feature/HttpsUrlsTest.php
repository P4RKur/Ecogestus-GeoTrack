<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use Filament\Panel;
use Filament\Support\Facades\FilamentAsset;
use Tests\TestCase;

/**
 * Atrás do proxy do Coolify o pedido chega à aplicação em http: com APP_URL https, todos os endereços
 * gerados no arranque (favicon, scripts do painel) têm de sair em https, ou o browser bloqueia-os.
 */
class HttpsUrlsTest extends TestCase
{
    public function test_boot_time_urls_use_https_when_app_url_is_https(): void
    {
        // pedido em http, como chega do proxy
        $this->assertStringStartsWith('http://', url('/'));

        config(['app.url' => 'https://geotrack.example']);

        // os mesmos passos do arranque, pela mesma ordem: AppServiceProvider::register, painel, boot
        (new AppServiceProvider($this->app))->register();
        $panel = (new AdminPanelProvider($this->app))->panel(Panel::make());
        (new AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('https://', asset('favicon.png'));
        $this->assertStringStartsWith('https://', $panel->getFavicon());

        $arrows = collect(FilamentAsset::getScripts())->map(fn ($s) => $s->getSrc())
            ->filter(fn ($src) => str_contains((string) $src, 'route-arrows'))
            ->last();
        $this->assertStringStartsWith('https://', $arrows);
    }

    public function test_page_behind_proxy_serves_https_assets_even_without_https_app_url(): void
    {
        // pedido como chega do Coolify: http para a aplicação, https no cabeçalho do proxy
        $html = $this->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443'])
            ->get('/admin/login')->assertOk()->getContent();

        preg_match('/<link[^>]+rel="icon"[^>]+href="([^"]+)"/', $html, $favicon);
        preg_match('/src="([^"]*route-arrows[^"]*)"/', $html, $arrows);

        $this->assertStringStartsWith('https://', $favicon[1] ?? '');
        $this->assertStringStartsWith('https://', $arrows[1] ?? '');
        $this->assertFileExists(public_path('js/geotrack/route-arrows.js'));
    }

    public function test_development_keeps_http(): void
    {
        config(['app.url' => 'http://localhost:8000']);
        (new AppServiceProvider($this->app))->register();

        $this->assertStringStartsWith('http://', asset('favicon.png'));
    }
}
