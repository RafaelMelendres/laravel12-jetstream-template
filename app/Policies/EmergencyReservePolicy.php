<?php

namespace App\Policies;

use App\Models\EmergencyReserve;
use App\Models\User;

/**
 * EmergencyReserve is per-user. Same privacy regime as Goal: owner-only
 * by default; Gestor visibility goes through MonetaryAccessGrant (US-3).
 */
class EmergencyReservePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, EmergencyReserve $reserve): bool
    {
        return $user->is_super_admin || $reserve->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->current_team_id !== null;
    }

    public function update(User $user, EmergencyReserve $reserve): bool
    {
        return $user->is_super_admin || $reserve->user_id === $user->id;
    }

    public function delete(User $user, EmergencyReserve $reserve): bool
    {
        return $user->is_super_admin || $reserve->user_id === $user->id;
    }
}
