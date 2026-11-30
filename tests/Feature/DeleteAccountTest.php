<?php

namespace Tests\Feature;

use App\Actions\Jetstream\DeleteUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Jetstream\Features;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** Users are part of the audit trail, so self-deletion is switched off. */
class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_deletion_is_disabled(): void
    {
        $this->assertFalse(Features::hasAccountDeletionFeatures());

        $this->actingAs(User::factory()->create())
            ->get('/user/profile')
            ->assertOk()
            ->assertDontSee('Delete Account');
    }

    public function test_the_delete_user_action_refuses_to_run(): void
    {
        $user = User::factory()->create();

        try {
            app(DeleteUser::class)->delete($user);
            $this->fail('Deleting a user should be refused.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->assertNotNull($user->fresh());
    }
}
