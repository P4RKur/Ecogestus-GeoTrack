<?php

namespace App\Providers;

use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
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

        // Datas guardadas em UTC; o painel mostra-as na hora da sede (configurável).
        FilamentTimezone::set(config('geotrack.display_timezone'));

        // Mapas no painel (Leaflet + agrupamento de pontos).
        FilamentAsset::register([
            Css::make('leaflet', 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css'),
            Css::make('leaflet-cluster', 'https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/MarkerCluster.css'),
            Css::make('leaflet-cluster-default', 'https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css'),
            Js::make('leaflet', 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js'),
            Js::make('leaflet-cluster', 'https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js'),
            Js::make('route-arrows', asset('js/geotrack/route-arrows.js')), // setas de direção nas rotas
        ]);

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by(
            strtolower((string) $request->input('email')).'|'.$request->ip()
        ));
    }
}
