<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/** Администрация на /admin - само за потребители с is_admin. */
class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        Table::configureUsing(fn (Table $table) => $table->emptyStateHeading('Още няма записи'));

        // Календар на български: ден.месец.година, от понеделник, 24 часа.
        $pickers = function (\Filament\Forms\Components\DateTimePicker $picker): void {
            $picker->native(false)->firstDayOfWeek(1)->seconds(false)->displayFormat(match (true) {
                $picker instanceof \Filament\Forms\Components\TimePicker => 'H:i',
                $picker instanceof \Filament\Forms\Components\DatePicker => 'd.m.Y',
                default => 'd.m.Y H:i',
            });
        };
        foreach ([\Filament\Forms\Components\DateTimePicker::class, \Filament\Forms\Components\DatePicker::class, \Filament\Forms\Components\TimePicker::class] as $class) {
            $class::configureUsing($pickers);
        }
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path(config('site.admin_path'))
            ->login(\App\Filament\Pages\Auth\Login::class)
            // Двуфакторен вход с приложение (Google Authenticator и др.) - задължителен за всички в панела.
            ->profile()
            ->multiFactorAuthentication([\Filament\Auth\MultiFactor\App\AppAuthentication::make()->recoverable()], isRequired: true)
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->brandName('Пиршество')
            ->favicon(asset('favicon.svg'))
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('1.6rem')
            ->colors(['primary' => Color::hex('#B8913F'), 'gray' => Color::Stone])
            ->font('Manrope')
            ->navigationGroups([
                NavigationGroup::make('За преглед'),
                NavigationGroup::make('Меню и продукти'),
                NavigationGroup::make('Маркетинг'),
                NavigationGroup::make('Сайт и настройки')->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->pages([Dashboard::class])
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => view('filament.filepond-bg')->render())
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => '<style>'
                // Без хоризонтален скрол в таблиците: текстът в клетките се пренася, действията остават на един ред.
                .'.fi-ta-cell .fi-ta-text,.fi-ta-cell .fi-ta-text-item,.fi-ta-cell .fi-ta-text-item-label,.fi-ta-cell .fi-ta-text-description{white-space:normal!important;overflow-wrap:break-word}'
                .'.fi-ta-header-cell,.fi-ta-header-cell *{white-space:normal!important}'
                .'.fi-ta-cell .fi-badge{white-space:normal}'
                .'.fi-ta-actions-cell,.fi-ta-actions,.fi-ta-actions *{white-space:nowrap!important}'
                .'.fi-sidebar-group-label{font-weight:700}'
                .'</style>')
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
            ->authMiddleware([Authenticate::class]);
    }
}
