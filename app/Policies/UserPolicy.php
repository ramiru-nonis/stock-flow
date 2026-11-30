<?php

namespace App\Policies;

use App\Models\User;

/**
 * Staff management. The target must always be a staff account, so the owner
 * cannot deactivate themselves or another owner by changing an id in a URL.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->isOwner();
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $user->isOwner();
    }

    public function deactivate(User $user, User $target): bool
    {
        return $user->isActive() && $user->isOwner() && $target->isStaff();
    }

    public function activate(User $user, User $target): bool
    {
        return $this->deactivate($user, $target);
    }
}
