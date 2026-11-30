<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

/** Every active user may read; only the owner may change. */
class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $user->isOwner();
    }

    public function update(User $user, Category $category): bool
    {
        return $user->isActive() && $user->isOwner();
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->isActive() && $user->isOwner();
    }
}
