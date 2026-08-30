<?php

namespace App\Providers\Filament;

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
use Livewire\Livewire;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /**
     * Déclare les middlewares « persistants » de Livewire.
     *
     * Filament n'applique ses authMiddleware que sur le rendu initial du panel ;
     * les POST envoyés sur /livewire/update (soumission de formulaires, actions,
     * etc.) ne passent que par les middlewares persistants + le groupe « web ».
     * Sans cela, EcoleContext et la vérification d'école active ne s'exécutent
     * pas à la soumission : ecole_id resterait null (violation NOT NULL).
     * L'ordre réel reste celui du groupe authMiddleware, car la liste
     * persistante ne sert que de « allow-list ».
     */
    public function boot(): void
    {
        Livewire::addPersistentMiddleware([
            \App\Http\Middleware\SetEcoleContext::class,
            \App\Http\Middleware\CheckEcoleIsActive::class,
        ]);
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName(fn () => config('app.name', 'GestScolaire'))
            ->font('sans')
            ->darkMode(true)
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->navigationGroups([
                'Administration',
                'Référentiels',
                'Académique',
                'Évaluations',
                'Documents',
            ])
            ->plugins([
                // L'intégration Spatie Permission est gérée via le trait HasRoles
                // sur le modèle User et les middleware rôle/permission de Spatie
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
                // Fixe EcoleContext + team Spatie après authentification.
                \App\Http\Middleware\SetEcoleContext::class,
                \App\Http\Middleware\CheckEcoleIsActive::class,
            ]);
    }
}
