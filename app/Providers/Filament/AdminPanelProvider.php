<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Enquiries\Widgets\EnquiryEmailWarningWidget;
use App\Http\Middleware\EnsureUserIsActive;
use Filament\FontProviders\LocalFontProvider;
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
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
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
            ->passwordReset()
            ->authGuard('web')
            ->viteTheme('resources/css/filament/admin/theme.css')
            // Self-hosted via the shared fonts.css in the theme; null URL keeps Filament from injecting external font links.
            ->font(config('design-system.fonts.sans'), null, LocalFontProvider::class)
            ->serifFont(config('design-system.fonts.serif'), null, LocalFontProvider::class)
            ->brandName('BORAK')
            ->brandLogo(asset('logo.png'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('images/borak-logo.svg'))
            ->colors([
                'primary' => Color::hex('#0F298F'),
                'gray' => Color::Stone,
            ])
            ->navigationGroups([
                NavigationGroup::make('Sales'),
                NavigationGroup::make('Website'),
                NavigationGroup::make('Investors & Governance'),
                NavigationGroup::make('Careers'),
                NavigationGroup::make('Settings & advanced')->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                // The Account widget adds no working information to a
                // business dashboard, so it is not registered; the user
                // menu already shows who is signed in.
                // Lives under Resources/Enquiries/Widgets, so discovery
                // never finds it: register it explicitly so the warning
                // also shows on the dashboard. Its canView() hides it
                // once a recipient exists.
                EnquiryEmailWarningWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                EnsureUserIsActive::class,
                Authenticate::class,
            ]);
    }
}
