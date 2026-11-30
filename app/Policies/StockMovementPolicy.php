<?php

namespace App\Policies;

use App\Models\StockMovement;
use App\Models\User;

class StockMovementPolicy
{
    /** The complete, filterable stock history is an owner-only feature. */
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->isOwner();
    }

    /** Owner and staff may both record stock in and stock out. */
    public function create(User $user): bool
    {
        return $user->isActive();
    }

    /** Audit records are permanent: nobody may change or remove them. */
    public function update(User $user, StockMovement $stockMovement): bool
    {
        return false;
    }

    public function delete(User $user, StockMovement $stockMovement): bool
    {
        return false;
    }
}
