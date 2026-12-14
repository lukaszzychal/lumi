<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Http\Middleware\EnterPlatformMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Platform panel for the people who run Lumi Cloud (not for salons): chains, plans, subscriptions.
 * Works across all tenants, so it switches the tenant context to system mode after login.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, fn (): string => view('filament.demo-credentials')->render())
            ->renderHook(PanelsRenderHook::PAGE_HEADER_WIDGETS_BEFORE, fn (): string => view('filament.panel-purpose')->render(), scopes: Dashboard::class)
            ->brandName('Lumi Cloud · platforma')
            ->colors(['primary' => self::primaryPalette(), 'gray' => Color::Stone])
            // No external font CDN (CSP, privacy): system fonts in the platform panel.
            ->font('ui-sans-serif, system-ui, sans-serif', provider: LocalFontProvider::class)
            ->strictAuthorization()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([AccountWidget::class])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnterPlatformMode::class,
            ], isPersistent: true);
    }

    /**
     * The brand colour as a Filament palette. Dark mode puts white text on shade 600, which reaches only
     * 4.26:1 in the generated palette, so 600 takes the darker 700 (light mode uses 400 with dark text).
     *
     * @return array<int, string>
     */
    private static function primaryPalette(): array
    {
        $palette = Color::hex('#9E4F2A');
        $palette[600] = $palette[700];

        return $palette;
    }
}
