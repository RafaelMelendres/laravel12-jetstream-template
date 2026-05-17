<?php

namespace App\Policies;

use App\Models\ParcelamentoGroup;
use App\Models\User;

class ParcelamentoGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ParcelamentoGroup $group): bool
    {
        return $user->is_super_admin || $group->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->current_team_id !== null;
    }

    public function update(User $user, ParcelamentoGroup $group): bool
    {
        return $user->is_super_admin || $group->user_id === $user->id;
    }

    public function delete(User $user, ParcelamentoGroup $group): bool
    {
        return $user->is_super_admin || $group->user_id === $user->id;
    }
}
