<?php

namespace App\Policies;

use App\Models\CampaignTag;
use App\Models\User;

/**
 * Authorization for CampaignTag (FR-003, T044).
 *
 *   SuperAdmin : full access, including across tenants (model query layer
 *                already enforces tenant scope; SuperAdmin bypasses via
 *                explicit withoutGlobalScope + audit).
 *   Gestor     : sees / creates / updates tags whose team_id matches their
 *                currentTeam (and they own that team). The global scope
 *                already filters by team_id; this policy adds the
 *                ownership check.
 *   Afiliado   : may create personal-referral tags bound to themselves
 *                (capability check) — but only inside the team they
 *                currently belong to (where the affiliate is attached as
 *                end_user). Cannot edit tags they didn't create.
 *   UsuárioFinal (no capability): cannot create tags. May own a
 *                personal-referral tag eventually (FR-046), but that is
 *                handled by GenerateUserReferralLink, not this policy.
 */
class CampaignTagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_super_admin
            || $this->isCurrentTeamOwner($user)
            || $user->is_affiliate;
    }

    public function view(User $user, CampaignTag $tag): bool
    {
        if ($user->is_super_admin) {
            return true;
        }
        if ($tag->team_id === $user->current_team_id && $this->isCurrentTeamOwner($user)) {
            return true;
        }
        if ($user->is_affiliate && $tag->bound_to_user_id === $user->id) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->is_super_admin
            || $this->isCurrentTeamOwner($user)
            || $user->is_affiliate;
    }

    public function update(User $user, CampaignTag $tag): bool
    {
        if ($user->is_super_admin) {
            return true;
        }
        if ($tag->created_by_user_id === $user->id) {
            return true;
        }
        if ($this->isCurrentTeamOwner($user) && $tag->team_id === $user->current_team_id) {
            return true;
        }

        return false;
    }

    public function delete(User $user, CampaignTag $tag): bool
    {
        return $this->update($user, $tag);
    }

    protected function isCurrentTeamOwner(User $user): bool
    {
        $team = $user->currentTeam;

        return $team !== null
            && $team->user_id === $user->id
            && ! $team->is_matriz
            && ! $team->personal_team;
    }
}
