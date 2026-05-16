<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\FortifyServiceProvider::class,
    App\Providers\HorizonServiceProvider::class,
    App\Providers\JetstreamServiceProvider::class,
    // Filament panel providers — descomentar quando T024/T025 forem
    // implementados (Phase 2 Foundational). Mantidos aqui como placeholder
    // para que o registro fique visível na revisão.
    // App\Providers\FilamentSuperAdminPanelProvider::class,
    // App\Providers\FilamentGestorPanelProvider::class,
];
