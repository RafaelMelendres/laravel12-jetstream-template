<?php

namespace App\Actions\TenantBinding;

use App\Models\CampaignTag;
use App\Models\Team;

/**
 * Resolves a signup-URL tag code to a tenant-binding decision (FR-003 + US1).
 *
 * Decision tree:
 *  1. If no code provided → bind to Matriz (`source=matriz`).
 *  2. Lookup tag by `code` ignoring the multi-tenant scope (signups happen
 *     pre-auth; the scope would deny everything). If missing/expired →
 *     fall back to Matriz silently (`source=matriz_fallback`).
 *  3. If the tag is Afiliado-bound (bound_to_user_id != null) → attach to
 *     Matriz AND record affiliate_referrer_id (`source=affiliate`).
 *     Edge: if a Gestor tag is ALSO Afiliado-bound (rare), Gestor binding
 *     wins for the team, Afiliado attribution is recorded — spec edge
 *     case "Tag attribution ambiguity".
 *  4. Otherwise the tag belongs to a Gestor team:
 *     - If the team is the Matriz → treat as no-attribution (`source=matriz`).
 *     - If the team is blocked → fall back to Matriz silently
 *       (`source=matriz_fallback`, original_tag_id preserved for audit).
 *     - Else bind to that team (`source=gestor`).
 *
 * Always returns a valid SignupTagResolution. Throws only if the Matriz
 * team is missing (which is a system invariant violation — Matriz must
 * exist via seeder before any user can sign up).
 */
class ResolveSignupTag
{
    public static function run(?string $code): SignupTagResolution
    {
        $matriz = self::matriz();

        if ($code === null || trim($code) === '') {
            return new SignupTagResolution(
                team_id: $matriz->id,
                affiliate_referrer_id: null,
                source: 'matriz',
            );
        }

        // Public signup flow — no authenticated user yet, so the global
        // BelongsToCurrentTeam scope would deny everything. Explicit bypass.
        $tag = CampaignTag::withoutGlobalScope('current_team')
            ->where('code', $code)
            ->first();

        if ($tag === null || $tag->isExpired()) {
            return new SignupTagResolution(
                team_id: $matriz->id,
                affiliate_referrer_id: null,
                source: 'matriz_fallback',
                original_tag_id: $tag?->id,
            );
        }

        // Affiliate-bound tag: user attaches to Matriz, affiliate referral
        // recorded. Edge case: if the tag is ALSO under a Gestor team,
        // Gestor binding wins below; we still record affiliate referral.
        $affiliateReferrerId = $tag->bound_to_user_id;

        // The team that owns the tag.
        $taggedTeam = Team::withoutGlobalScope('current_team')->find($tag->team_id);

        if ($taggedTeam === null || $taggedTeam->is_matriz) {
            // Tag belongs to Matriz (SuperAdmin-issued platform-wide tag)
            // OR the team was deleted: attach to Matriz; if affiliate, keep
            // the referrer.
            return new SignupTagResolution(
                team_id: $matriz->id,
                affiliate_referrer_id: $affiliateReferrerId,
                source: $affiliateReferrerId !== null ? 'affiliate' : 'matriz',
                original_tag_id: $tag->id,
            );
        }

        if ($taggedTeam->is_blocked) {
            // Spec edge case: "Tag for a blocked Gestor" → silent fallback.
            return new SignupTagResolution(
                team_id: $matriz->id,
                affiliate_referrer_id: $affiliateReferrerId,
                source: 'matriz_fallback',
                original_tag_id: $tag->id,
            );
        }

        // Healthy Gestor tag.
        return new SignupTagResolution(
            team_id: $taggedTeam->id,
            affiliate_referrer_id: $affiliateReferrerId,
            source: 'gestor',
            original_tag_id: $tag->id,
        );
    }

    protected static function matriz(): Team
    {
        $matriz = Team::withoutGlobalScope('current_team')
            ->where('is_matriz', true)
            ->first();

        if ($matriz === null) {
            throw new \RuntimeException(
                'Matriz team is missing. Run MatrizTeamSeeder before allowing signups.'
            );
        }

        return $matriz;
    }
}
