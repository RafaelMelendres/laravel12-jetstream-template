<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsureGestorRole;
use App\Http\Middleware\EnsureTeamSwitch;
use App\Http\Middleware\RejectBlockedGestor;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Gestor Filament panel mounted at /gestor. Resources/Pages/Widgets
 * specific to Gestores are auto-discovered under app/Filament/Gestor/...
 *
 * Auth chain (after Authenticate):
 *   EnsureTeamSwitch    — guarantees current_team_id is set (Principle I).
 *   EnsureGestorRole    — denies anyone who isn't the owner of a non-Matriz,
 *                         non-personal team currently selected (canonical
 *                         Gestor check, derived from teams.user_id).
 *   RejectBlockedGestor — FR-039: denies access for owners of blocked teams.
 *
 * White-label theming (primary color, logo) will switch per-team via
 * tenant-aware FilamentColor registration in T182/T183 (Phase Polish).
 */
class GestorPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('gestor')
            ->path('gestor')
            ->login()
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->discoverResources(in: app_path('Filament/Gestor/Resources'), for: 'App\Filament\Gestor\Resources')
            ->discoverPages(in: app_path('Filament/Gestor/Pages'), for: 'App\Filament\Gestor\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Gestor/Widgets'), for: 'App\Filament\Gestor\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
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
                EnsureTeamSwitch::class,
                EnsureGestorRole::class,
                RejectBlockedGestor::class,
            ]);
    }
}
