<?php

namespace App\Services\Pwa;

use App\Models\Team;

/**
 * Generates the Web App Manifest as a PHP array, merging platform defaults
 * (`config/pwa.php`) with white-label overrides from the user's current
 * Team (research D-10).
 *
 * Used by PwaManifestController on GET /manifest.webmanifest.
 */
class ManifestRenderer
{
    /**
     * @return array<string, mixed>
     */
    public function render(?Team $team = null): array
    {
        $defaults = config('pwa.defaults', []);

        if ($team === null) {
            return $defaults;
        }

        $manifest = $defaults;

        if (! empty($team->name)) {
            $manifest['name'] = $team->name;
            $manifest['short_name'] = mb_substr($team->name, 0, 12);
        }
        if (! empty($team->brand_primary_color)) {
            $manifest['theme_color'] = $team->brand_primary_color;
        }
        if (! empty($team->brand_secondary_color)) {
            $manifest['background_color'] = $team->brand_secondary_color;
        }
        if (! empty($team->brand_logo_path)) {
            $logoUrl = '/storage/'.ltrim($team->brand_logo_path, '/');
            $manifest['icons'] = [
                [
                    'src' => $logoUrl,
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => $logoUrl,
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
            ];
        }

        return $manifest;
    }
}
