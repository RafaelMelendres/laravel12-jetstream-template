<?php

namespace App\Policies;

use App\Models\Goal;
use App\Models\User;

/**
 * Goals belong exclusively to their owner User. Gestor visibility is
 * mediated by the Privacy-Hybrid panel (US-3) and gated by a
 * MonetaryAccessGrant — handled in a separate policy/scope, not here.
 * SuperAdmin sees everything via explicit `withoutGlobalScope` calls
 * (audited).
 */
class GoalPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Goal $goal): bool
    {
        return $user->is_super_admin || $goal->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->current_team_id !== null;
    }

    public function update(User $user, Goal $goal): bool
    {
        return $user->is_super_admin || $goal->user_id === $user->id;
    }

    public function delete(User $user, Goal $goal): bool
    {
        return $user->is_super_admin || $goal->user_id === $user->id;
    }
}
