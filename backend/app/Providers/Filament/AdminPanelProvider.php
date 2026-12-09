<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditPassword;
use App\Filament\Support\GeoColors;
use Filament\FontProviders\LocalFontProvider;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\RestrictPanelHost;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile(EditPassword::class, isSimple: false)
            ->passwordReset() // email com link; em produção usa a conta SMTP do domínio (docs/GUIA-PRODUCAO.md)
            ->brandName('EcoGestus GeoTrack')
            ->brandLogo(fn () => view('filament.brand'))
            ->darkModeBrandLogo(fn () => view('filament.brand', ['dark' => true]))
            ->brandLogoHeight('2.5rem')
            ->favicon(fn () => asset('favicon.svg')) // gerado em cada pedido (https atrás do proxy)
            // Tema do protótipo Figma (docs/ANALISE-RENOVACAO.md, fase 3): cores aqui, forma e tipografia no theme.css.
            ->colors([
                'primary' => GeoColors::primary(),
                'gray' => GeoColors::gray(),
                'danger' => Color::hex('#c44f48'),
                'warning' => Color::hex('#ca8225'),
                'info' => Color::hex('#2f78b7'),
                'success' => GeoColors::primary(),
            ])
            ->font('DM Sans Variable', provider: LocalFontProvider::class) // alojada no servidor (theme.css)
            ->viteTheme('resources/css/filament/admin/theme.css')
            // Barra lateral fixa, sem recolher no desktop, como no Figma (o tema prende-a à altura total).
            ->sidebarWidth('16rem')
            ->navigationGroups([
                NavigationGroup::make('Trabalho de campo'),
                NavigationGroup::make('Administração'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            // Sino (fase 5): exportação pronta / falhada e conflitos novos para rever.
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            // Pesquisa global (fase 5): registos, projetos e equipa; Ctrl+K / ⌘K
            ->globalSearchKeyBindings(['ctrl+k', 'command+k'])
            ->globalSearchFieldKeyBindingSuffix()
            ->middleware([
                RestrictPanelHost::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                RequirePasswordChange::class,
            ]);
    }
}
