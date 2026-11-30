<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** These tests use real tokens sent in the Authorization header. */
class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string}> */
    public static function protectedEndpoints(): array
    {
        return [
            'user' => ['getJson', '/api/user'],
            'products' => ['getJson', '/api/products'],
            'product' => ['getJson', '/api/products/1'],
            'low stock' => ['getJson', '/api/low-stock'],
            'movements' => ['getJson', '/api/stock-movements'],
            'record movement' => ['postJson', '/api/stock-movements'],
            'revoke current' => ['deleteJson', '/api/tokens/current'],
            'revoke all' => ['deleteJson', '/api/tokens'],
        ];
    }

    #[DataProvider('protectedEndpoints')]
    public function test_unauthenticated_requests_are_rejected(string $method, string $uri): void
    {
        $this->{$method}($uri)->assertUnauthorized();
    }

    public function test_requests_without_an_accept_header_still_get_json(): void
    {
        $this->get('/api/products')->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_an_invalid_token_is_rejected(): void
    {
        $this->withToken('1|not-a-real-token')->getJson('/api/products')->assertUnauthorized();
    }

    public function test_a_valid_token_works(): void
    {
        $token = $this->staff()->createToken('test', ['inventory:read'])->plainTextToken;

        $this->withToken($token)->getJson('/api/products')->assertOk();
    }

    public function test_an_expired_token_is_rejected(): void
    {
        $token = $this->staff()->createToken('test', ['inventory:read'], now()->subMinute())->plainTextToken;

        $this->withToken($token)->getJson('/api/products')->assertUnauthorized();
    }

    public function test_a_token_can_be_obtained_with_valid_credentials(): void
    {
        $user = $this->staff();

        $response = $this->postJson('/api/tokens', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'Till tablet',
        ])->assertCreated()
            ->assertJsonStructure(['token', 'token_type', 'abilities', 'expires_at', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonMissingPath('user.password');

        $this->assertNotNull($user->tokens()->sole()->expires_at);
        $this->withToken($response->json('token'))->getJson('/api/user')->assertOk()->assertJsonPath('data.role', 'staff');
    }

    public function test_bad_credentials_do_not_issue_a_token(): void
    {
        $user = $this->staff();

        $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'wrong', 'device_name' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_unknown_abilities_are_refused(): void
    {
        $user = $this->staff();

        $this->postJson('/api/tokens', [
            'email' => $user->email, 'password' => 'password', 'device_name' => 'x', 'abilities' => ['*'],
        ])->assertUnprocessable()->assertJsonValidationErrors('abilities.0');
    }

    public function test_deactivated_users_cannot_obtain_a_token(): void
    {
        $user = User::factory()->inactive()->create();

        $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'x'])
            ->assertUnprocessable();
    }

    public function test_a_password_alone_cannot_bypass_two_factor_authentication(): void
    {
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => encrypt('secret'),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'x'])
            ->assertForbidden();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_the_token_endpoint_is_rate_limited(): void
    {
        $payload = ['email' => 'someone@example.com', 'password' => 'guess', 'device_name' => 'x'];

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/tokens', $payload)->assertUnprocessable();
        }

        $this->postJson('/api/tokens', $payload)->assertTooManyRequests();
    }

    public function test_the_current_token_can_be_revoked(): void
    {
        $user = $this->staff();
        $token = $user->createToken('one')->plainTextToken;
        $user->createToken('two');

        $this->withToken($token)->deleteJson('/api/tokens/current')->assertNoContent();

        $this->assertSame(['two'], $user->tokens()->pluck('name')->all());

        $this->app['auth']->forgetGuards(); // start the next request signed out
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_all_tokens_can_be_revoked(): void
    {
        $user = $this->staff();
        $token = $user->createToken('one')->plainTextToken;
        $user->createToken('two');

        $this->withToken($token)->deleteJson('/api/tokens')->assertNoContent();

        $this->assertCount(0, $user->tokens()->get());
    }

    public function test_a_deactivated_user_with_a_token_is_blocked(): void
    {
        $user = $this->staff();
        $token = $user->createToken('one')->plainTextToken;
        // Bypass deactivate() (which deletes tokens) to test the middleware.
        $user->forceFill(['is_active' => false])->save();

        $this->withToken($token)->getJson('/api/products')->assertForbidden();
    }
}
