<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // No test may reach a real external service. Any un-faked request fails.
        Http::preventStrayRequests();

        // Feature tests must not depend on a built front-end (public/build).
        $this->withoutVite();
    }

    /**
     * Runs before RefreshDatabase wipes anything. A cached config or a shell
     * variable can override phpunit.xml, so check the database actually in use.
     */
    protected function setUpTraits()
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Refusing to run tests against \"{$database}\": the test database name must end in \"_test\". "
                .'Try "php artisan config:clear" and check your DB_* environment variables.'
            );
        }

        return parent::setUpTraits();
    }

    protected function owner(): User
    {
        return User::factory()->owner()->create();
    }

    protected function staff(): User
    {
        return User::factory()->staff()->create();
    }
}
