<?php

return [

    /*
    |--------------------------------------------------------------------------
    | PWA Manifest defaults
    |--------------------------------------------------------------------------
    |
    | Valores default do PWA. Cada tenant (Team) pode sobrescrever name,
    | short_name, theme_color e icons em runtime via
    | App\Services\Pwa\ManifestRenderer (D-04, D-10). Ver controller
    | App\Http\Controllers\PwaManifestController na rota GET
    | /manifest.webmanifest.
    |
    */

    'defaults' => [
        'name' => env('PWA_NAME', 'Wallet Core'),
        'short_name' => env('PWA_SHORT_NAME', 'Wallet'),
        'description' => env(
            'PWA_DESCRIPTION',
            'Plataforma de Gestão Financeira'
        ),
        'start_url' => '/dashboard',
        'scope' => '/',
        'display' => 'standalone',
        'orientation' => 'portrait',
        'background_color' => '#0F172A',
        'theme_color' => '#5856EB',
        'lang' => 'pt-BR',
        'dir' => 'ltr',
        'icons' => [
            [
                'src' => '/img/pwa/icon-192.png',
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ],
            [
                'src' => '/img/pwa/icon-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ],
        ],
    ],

    /*
    | Whitelist de assets pré-cacheados pelo service worker
    | (resources/views/pwa/service-worker.blade.php).
    */
    'precache' => [
        '/',
        '/dashboard',
        '/manifest.webmanifest',
    ],

    /*
    | Estratégia de cache do service worker.
    | Edge case spec "PWA offline behavior": transações criadas offline são
    | enfileiradas em IndexedDB e submetidas no reconnect (V1.1 — atualmente
    | só app shell cache).
    */
    'cache_strategy' => env('PWA_CACHE_STRATEGY', 'stale-while-revalidate'),

];
