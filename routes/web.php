<?php

use App\Http\Controllers\PwaManifestController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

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
