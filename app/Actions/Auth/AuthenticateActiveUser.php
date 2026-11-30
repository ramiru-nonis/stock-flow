<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Credential check shared by the web login (Fortify) and the API token
 * endpoint. User lookup, password verification and rehashing are all done by
 * Laravel's own user provider; this only adds the "account is active" rule.
 */
class AuthenticateActiveUser
{
    public function __invoke(string $email, string $password): ?User
    {
        $provider = Auth::createUserProvider(config('auth.guards.web.provider'));
        $credentials = ['email' => $email, 'password' => $password];

        /** @var User|null $user */
        $user = $provider->retrieveByCredentials($credentials);

        if ($user === null || ! $provider->validateCredentials($user, $credentials) || ! $user->isActive()) {
            return null;
        }

        $provider->rehashPasswordIfRequired($user, $credentials);

        return $user;
    }
}
