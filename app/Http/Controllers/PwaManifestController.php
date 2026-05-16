<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Services\Pwa\ManifestRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * GET /manifest.webmanifest — returns the tenant-aware PWA manifest.
 *
 * The manifest is dynamic per Team: if the user is authenticated and has
 * a current Team with branding configured, those values override the
 * platform defaults (config/pwa.php). Unauthenticated callers get the
 * defaults — this is the install-prompt path before login.
 *
 * Returns Content-Type: application/manifest+json with a short cache
 * (5 min — enough to coalesce install prompts, short enough to pick up
 * Gestor branding edits quickly).
 */
class PwaManifestController extends Controller
{
    public function __invoke(Request $request, ManifestRenderer $renderer): Response
    {
        $team = $request->user()?->currentTeam;
        $manifest = $renderer->render($team instanceof Team ? $team : null);

        return response(
            json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            200,
            [
                'Content-Type' => 'application/manifest+json',
                'Cache-Control' => 'public, max-age=300',
            ]
        );
    }
}
