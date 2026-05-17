<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

/**
 * Category — system categories (`is_system=true`) are read-only for end
 * users. Personal categories belong to their owner.
 */
class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Category $category): bool
    {
        if ($user->is_super_admin) {
            return true;
        }
        if ($category->is_system) {
            return $category->team_id === $user->current_team_id;
        }

        return $category->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->current_team_id !== null;
    }

    public function update(User $user, Category $category): bool
    {
        if ($category->is_system) {
            return $user->is_super_admin;
        }

        return $user->is_super_admin || $category->user_id === $user->id;
    }

    public function delete(User $user, Category $category): bool
    {
        if ($category->is_system) {
            return $user->is_super_admin;
        }

        return $user->is_super_admin || $category->user_id === $user->id;
    }
}
