<?php

namespace App\Actions\TenantBinding;

use App\Actions\Audit\RecordAuditEntry;
use App\Models\Team;
use App\Models\User;

/**
 * Final step of any signup flow (email/password OR social): attach a
 * just-created User to the resolved tenant (Gestor or Matriz), set
 * `current_team_id`, and write an audit row.
 *
 * Pre-conditions:
 *   - User already exists and has a personal team (Jetstream convention).
 *   - SignupTagResolution was returned by ResolveSignupTag::run.
 *   - The User's affiliate_referrer_id was already set during create()
 *     by the caller — keeping that decision local to the User row.
 */
class AttachUserToResolvedTenant
{
    public static function run(User $user, SignupTagResolution $resolution): void
    {
        $team = Team::withoutGlobalScope('current_team')->findOrFail($resolution->team_id);

        if ($team->user_id !== $user->id && ! $user->belongsToTeam($team)) {
            $user->teams()->attach($team, ['role' => 'end_user']);
        }

        $user->forceFill(['current_team_id' => $team->id])->save();

        RecordAuditEntry::run(
            event: 'user.signup_tag_resolved',
            subject: $user,
            causer: $user,
            properties: [
                'tag_source' => $resolution->source,
                'original_tag_id' => $resolution->original_tag_id,
                'bound_team_id' => $resolution->team_id,
                'affiliate_referrer_id' => $resolution->affiliate_referrer_id,
            ],
        );
    }
}
