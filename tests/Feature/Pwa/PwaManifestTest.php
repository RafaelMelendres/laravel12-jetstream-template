<?php

namespace Tests\Feature\Pwa;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MultiTenantTestCase;

/**
 * PWA manifest renders tenant-aware values (research D-10, D-04, T027).
 *
 *  - Anonymous request returns platform defaults.
 *  - Authenticated user with branded team returns brand-injected manifest.
 *  - Service worker file is served as application/javascript.
 */
class PwaManifestTest extends MultiTenantTestCase
{
    use RefreshDatabase;

    public function test_manifest_returns_defaults_for_anonymous(): void
    {
        $response = $this->get('/manifest.webmanifest');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/manifest+json');
        $payload = json_decode($response->getContent(), true);
        $this->assertSame(config('pwa.defaults.name'), $payload['name']);
        $this->assertSame(config('pwa.defaults.theme_color'), $payload['theme_color']);
    }

    public function test_manifest_injects_team_branding_for_authenticated_user(): void
    {
        ['user' => $user, 'team' => $team] = $this->actingInFreshTenant([], [
            'name' => 'Wallet Acme',
            'brand_primary_color' => '#FF6600',
            'brand_secondary_color' => '#FFFFFF',
        ]);

        $response = $this->get('/manifest.webmanifest');

        $response->assertOk();
        $payload = json_decode($response->getContent(), true);
        $this->assertSame('Wallet Acme', $payload['name']);
        $this->assertSame('#FF6600', $payload['theme_color']);
        $this->assertSame('#FFFFFF', $payload['background_color']);
    }

    public function test_service_worker_is_served_as_javascript(): void
    {
        $response = $this->get('/service-worker.js');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/javascript');
        $response->assertHeader('Service-Worker-Allowed', '/');
        $response->assertSee('CACHE_NAME', escape: false);
    }
}
