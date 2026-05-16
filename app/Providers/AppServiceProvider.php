<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Apple\AppleExtendSocialite;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        seo()
            ->site('Promovaweb')
            ->title(
                default: 'Laravel 12 Jetstream Livewire Starter Kit',
                modify: fn (string $title) => $title.' | Promovaweb'
            )
            ->description(default: 'We are a development agency ...')
            ->twitterSite('@promovaweb');

        // Register the Apple Sign In provider for Laravel Socialite
        // (FR-002, research D-05). Google works out of the box; Apple
        // requires this listener to be registered.
        Event::listen(SocialiteWasCalled::class, [AppleExtendSocialite::class, 'handle']);

        // Load Pennant feature-flag definitions from app/Pennant/features.php.
        // Each call to Feature::define() inside that file registers a flag
        // that the rest of the app can query via @feature directives or
        // Feature::active().
        $definitions = require app_path('Pennant/features.php');
        $definitions();
    }
}
