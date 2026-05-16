<?php

use App\Http\Controllers\PwaManifestController;
use App\Http\Controllers\SignupTagController;
use App\Http\Controllers\SocialLoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Tagged signup landing (US1, FR-003). Drops a cookie + redirects to
// /register. The bare /signup variant (no code) still routes here so the
// fallback-to-Matriz path is exercised consistently.
Route::get('/signup/{code?}', SignupTagController::class)
    ->where('code', '[A-Za-z0-9\-_]+')
    ->name('signup.tag');

// Social login (FR-002, US1 T034 + T035).
Route::get('/oauth/{provider}/redirect', [SocialLoginController::class, 'redirect'])
    ->where('provider', 'google|apple')
    ->name('oauth.redirect');
Route::get('/oauth/{provider}/callback', [SocialLoginController::class, 'callback'])
    ->where('provider', 'google|apple')
    ->name('oauth.callback');

// PWA — tenant-aware manifest + service worker (T027).
Route::get('/manifest.webmanifest', PwaManifestController::class)
    ->name('pwa.manifest');

Route::get('/service-worker.js', function () {
    return response()
        ->view('pwa.service-worker')
        ->header('Content-Type', 'application/javascript')
        ->header('Service-Worker-Allowed', '/')
        ->header('Cache-Control', 'public, max-age=0, must-revalidate');
})->name('pwa.service-worker');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});
