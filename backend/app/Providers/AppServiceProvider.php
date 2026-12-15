<?php

namespace App\Providers;

use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Table;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /** Opções de "por página" em todo o painel (tabelas e Galeria). */
    public const PER_PAGE = [10, 20, 50, 100];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Em produção o HTTPS termina no proxy (Coolify): o arranque corre antes de o pedido ser
        // reconhecido como https, e os endereços gerados nessa fase (favicon e scripts do painel)
        // saíam com http:// — bloqueados pelo browser. No register, antes do painel ser configurado.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // Sessão da app expira só após N dias sem uso: cada pedido atualiza last_used_at (renovação automática).
        Sanctum::authenticateAccessTokensUsing(fn (PersonalAccessToken $token, bool $isValid) => $isValid
            && ($token->last_used_at ?? $token->created_at)?->gt(now()->subDays(config('geotrack.token_idle_days'))));

        // Itens por página iguais em todas as tabelas do painel: 10, 20, 50, 100.
        Table::configureUsing(fn (Table $table) => $table
            ->paginationPageOptions(self::PER_PAGE)
            ->defaultPaginationPageOption(10));

        // Datas guardadas em UTC; o painel mostra-as na hora da sede (configurável).
        FilamentTimezone::set(config('geotrack.display_timezone'));

        // Mapas no painel (Leaflet + agrupamento de pontos).
        FilamentAsset::register([
            Css::make('leaflet', 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css'),
            Css::make('leaflet-cluster', 'https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/MarkerCluster.css'),
            Css::make('leaflet-cluster-default', 'https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css'),
            Js::make('leaflet', 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js'),
            Js::make('leaflet-cluster', 'https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js'),
        ]);

        // Setas de direção nas rotas: ficheiro local, publicado em public/js/geotrack/ pelo
        // `php artisan filament:assets`; o endereço é gerado em cada pedido (já com o https do proxy).
        FilamentAsset::register([
            Js::make('route-arrows', resource_path('js/geotrack/route-arrows.js')),
            Js::make('track-ends', resource_path('js/geotrack/track-ends.js')), // início e fim dos percursos
        ], package: 'geotrack');

        // 10/min por email+IP e, mudando de IP, 30/hora por email.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by(strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perHour(30)->by('email:'.strtolower((string) $request->input('email'))),
        ]);

        // Sincronização da app, por utilizador. Folgado para o uso real (um telemóvel com centenas de registos
        // por enviar faz poucas dezenas de pedidos por minuto); trava só abusos ou uma app em ciclo.
        // Com 429 a app guarda tudo e tenta de novo na sincronização seguinte.
        RateLimiter::for('sync', fn (Request $request) => Limit::perMinute(120)->by('sync:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('photos', fn (Request $request) => Limit::perMinute(300)->by('photos:'.($request->user()?->id ?: $request->ip())));
    }
}
