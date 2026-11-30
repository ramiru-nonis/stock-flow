<?php

namespace Tests\Feature\Authorization;

use App\Enums\UserRole;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'New Starter',
            'email' => 'starter@example.com',
            'password' => 'a-strong-password-1',
            'password_confirmation' => 'a-strong-password-1',
            ...$overrides,
        ];
    }

    public function test_staff_cannot_manage_staff_accounts(): void
    {
        $colleague = $this->staff();
        $this->actingAs($this->staff());

        $this->get(route('staff.index'))->assertForbidden();
        $this->get(route('staff.create'))->assertForbidden();
        $this->post(route('staff.store'), $this->payload())->assertForbidden();
        $this->patch(route('staff.deactivate', $colleague))->assertForbidden();
        $this->patch(route('staff.activate', $colleague))->assertForbidden();

        $this->assertTrue($colleague->fresh()->is_active);
        $this->assertDatabaseMissing('users', ['email' => 'starter@example.com']);
    }

    public function test_owner_can_view_and_add_staff(): void
    {
        $this->actingAs($this->owner());

        $this->get(route('staff.index'))->assertOk();
        $this->get(route('staff.create'))->assertOk();
        $this->post(route('staff.store'), $this->payload(['email' => 'Starter@Example.com']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('staff.index'));

        $created = User::query()->where('email', 'starter@example.com')->sole();
        $this->assertSame(UserRole::Staff, $created->role);
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('a-strong-password-1', $created->password));
    }

    public function test_the_staff_form_can_never_create_an_owner(): void
    {
        $this->actingAs($this->owner())
            ->post(route('staff.store'), $this->payload(['role' => 'owner', 'is_active' => '0']))
            ->assertSessionHasNoErrors();

        $created = User::query()->where('email', 'starter@example.com')->sole();
        $this->assertSame(UserRole::Staff, $created->role);
        $this->assertTrue($created->is_active);
    }

    public function test_role_is_not_mass_assignable(): void
    {
        $user = $this->staff();

        $user->update(['role' => 'owner']);

        $this->assertSame(UserRole::Staff, $user->fresh()->role);
    }

    public function test_updating_a_profile_cannot_change_the_role(): void
    {
        $user = $this->staff();

        $this->actingAs($user)->put('/user/profile-information', [
            'name' => 'Renamed',
            'email' => $user->email,
            'role' => 'owner',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Renamed', $user->fresh()->name);
        $this->assertSame(UserRole::Staff, $user->fresh()->role);
    }

    public function test_new_staff_details_are_validated(): void
    {
        $existing = $this->staff();

        $this->actingAs($this->owner())->post(route('staff.store'), $this->payload([
            'name' => '',
            'email' => $existing->email,
            'password' => 'short',
            'password_confirmation' => 'different',
        ]))->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_deactivating_staff_revokes_access_but_keeps_their_history(): void
    {
        $member = $this->staff();
        $member->createToken('phone');
        $movement = StockMovement::factory()->for($member)->create();

        $this->actingAs($this->owner())->patch(route('staff.deactivate', $member))->assertSessionHas('success');

        $this->assertFalse($member->fresh()->is_active);
        $this->assertCount(0, $member->tokens()->get());
        $this->assertSame($member->name, $movement->fresh()->user->name);

        $this->get(route('stock-history.index'))->assertOk()->assertSee($member->name);

        $this->patch(route('staff.activate', $member))->assertSessionHas('success');
        $this->assertTrue($member->fresh()->is_active);
    }

    public function test_an_owner_account_cannot_be_deactivated(): void
    {
        $owner = $this->owner();
        $otherOwner = $this->owner();
        $this->actingAs($owner);

        $this->patch(route('staff.deactivate', $owner))->assertForbidden();
        $this->patch(route('staff.deactivate', $otherOwner))->assertForbidden();

        $this->assertTrue($owner->fresh()->is_active);
        $this->assertTrue($otherOwner->fresh()->is_active);
    }

    public function test_owner_accounts_are_created_from_the_console_only(): void
    {
        $this->artisan('shop:create-owner')
            ->expectsQuestion('Owner name', 'Shop Boss')
            ->expectsQuestion('Owner email', 'Boss@Example.com')
            ->expectsQuestion('Password', 'a-strong-password-1')
            ->expectsQuestion('Confirm password', 'a-strong-password-1')
            ->assertSuccessful();

        $this->assertSame(UserRole::Owner, User::query()->where('email', 'boss@example.com')->sole()->role);
    }
}
