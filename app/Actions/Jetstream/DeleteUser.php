<?php

namespace App\Actions\Jetstream;

use App\Models\User;
use Laravel\Jetstream\Contracts\DeletesUsers;

class DeleteUser implements DeletesUsers
{
    /**
     * Account deletion is disabled in config/jetstream.php. Jetstream still
     * expects this binding, so it refuses outright as a second safeguard:
     * users must remain for the stock audit trail.
     */
    public function delete(User $user): void
    {
        abort(403, 'Accounts cannot be deleted. The shop owner can deactivate staff accounts.');
    }
}
