<?php

namespace App\Providers;

use App\Actions\Jetstream\DeleteUser;
use App\Enums\ApiAbility;
use Illuminate\Support\ServiceProvider;
use Laravel\Jetstream\Jetstream;

class JetstreamServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configurePermissions();

        Jetstream::deleteUsersUsing(DeleteUser::class);
    }

    /**
     * Abilities offered on the "API Tokens" page. An ability only narrows what
     * a token may do; the user's role is still enforced by the policies.
     */
    protected function configurePermissions(): void
    {
        Jetstream::defaultApiTokenPermissions([ApiAbility::Read->value]);

        Jetstream::permissions(ApiAbility::values());
    }
}
