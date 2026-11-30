<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/** Every active user may read; only the owner may change. */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Product $product): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $user->isOwner();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isActive() && $user->isOwner();
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->isActive() && $user->isOwner();
    }
}
