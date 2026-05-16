<?php

use Laravel\Pennant\Feature;

/**
 * Pennant feature flag definitions.
 *
 * Registered from AppServiceProvider::boot(). Each Feature::define()
 * receives the resolver scope (User by default) and returns whether the
 * feature is active for that scope. Pass `null` from the call site to
 * resolve in the global scope.
 *
 * Conventions:
 *   - Slug uses kebab-case prefixed by the area (auth-, wallet-, pdf-).
 *   - Activate by editing the closure or via `php artisan pennant:activate`.
 */

return function (): void {
    /*
     * Gates the rendering of Google + Apple buttons on /login and /register.
     * Default: active globally. Switch to per-user logic when staging A/B
     * rollouts.
     */
    Feature::define('auth-social-login', fn ($scope = null) => true);
};
