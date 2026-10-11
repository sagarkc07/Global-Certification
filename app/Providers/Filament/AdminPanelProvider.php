<?php

namespace App\Providers\Filament;

use App\Filament\Pages\PhoneNotifications;
use Filament\Actions\Action;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /**
     * Hand-tuned blue palette: Filament only gives buttons solid colour with white text when
     * shades 500-600 meet WCAG AA against white, which Color::hex('#0071e3') falls short of.
     */
    private const PRIMARY = [
        50 => '#f0f6ff', 100 => '#e0edff', 200 => '#c2dcff', 300 => '#94c2ff', 400 => '#4f9cf9',
        500 => '#0077ed', 600 => '#0071e3', 700 => '#0062c4', 800 => '#00519f', 900 => '#003f7d', 950 => '#00264d',
    ];

    /**
     * No ->login() here: admins sign in through the main Fortify login page,
     * and guests hitting /admin are redirected to route('login').
     */
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName(config('app.name'))
            ->brandLogo(fn () => view('filament.admin.brand'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('favicon.svg'))
            ->colors([
                'primary' => array_map(Color::convertToOklch(...), self::PRIMARY),
                'gray' => Color::Zinc,
                'info' => Color::Sky,
            ])
            // The system font stack is set in the theme; nothing is downloaded from font CDNs.
            ->font('system-ui', provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->defaultThemeMode(ThemeMode::Light)
            ->spa()
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            ->unsavedChangesAlerts()
            ->databaseTransactions()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('filament.admin.app-head'))
            ->renderHook(PanelsRenderHook::BODY_END, fn (): View => view('filament.admin.app-badge'))
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->navigationGroups([
                NavigationGroup::make('Requests'),
                NavigationGroup::make('Catalog'),
                NavigationGroup::make('Website content'),
                NavigationGroup::make('Insights'),
                NavigationGroup::make('Administration')->collapsed(),
            ])
            ->navigationItems([
                NavigationItem::make('View website')
                    ->url(fn (): string => route('home'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->sort(99),
            ])
            ->userMenuItems([
                Action::make('account-settings')
                    ->label(__('Account settings'))
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->url(fn (): string => route('profile.edit')),
                Action::make('change-password')
                    ->label(__('Change password'))
                    ->icon(Heroicon::OutlinedKey)
                    ->url(fn (): string => route('security.edit')),
                Action::make('phone-notifications')
                    ->label(__('Phone notifications'))
                    ->icon(Heroicon::OutlinedDevicePhoneMobile)
                    ->url(fn (): string => PhoneNotifications::getUrl()),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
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
                Authenticate::class,
            ]);
    }

    public function boot(): void
    {
        FilamentTimezone::set(config('site.timezone'));
    }
}
