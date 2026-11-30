<?php

namespace Tests\Feature;

use App\Enums\MovementType;
use App\Livewire\StockMovementForm;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class StockMovementFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_staff_can_open_both_stock_pages(): void
    {
        foreach ([$this->owner(), $this->staff()] as $user) {
            $this->actingAs($user)->get(route('stock.in'))->assertOk()->assertSeeLivewire(StockMovementForm::class);
            $this->actingAs($user)->get(route('stock.out'))->assertOk()->assertSeeLivewire(StockMovementForm::class);
        }
    }

    public function test_the_current_stock_is_shown_before_submitting(): void
    {
        $product = Product::factory()->withStock(37)->create();

        Livewire::actingAs($this->staff())
            ->test(StockMovementForm::class, ['type' => MovementType::Out])
            ->assertDontSee('Current stock')
            ->set('product_id', (string) $product->id)
            ->assertSee('Current stock')
            ->assertSee('37');
    }

    public function test_a_product_can_be_preselected_from_the_url(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->staff())->get(route('stock.in', ['product' => $product->id]))
            ->assertOk()
            ->assertSee('Current stock');
    }

    public function test_staff_can_record_stock_in_through_the_form(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $user = $this->staff();

        Livewire::actingAs($user)
            ->test(StockMovementForm::class, ['type' => MovementType::In])
            ->set('product_id', (string) $product->id)
            ->set('quantity', '5')
            ->set('reason', 'restock')
            ->set('note', 'Delivery')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('10 → 15 units')
            ->assertSet('quantity', '');

        $this->assertSame(15, $product->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['user_id' => $user->id, 'type' => 'in', 'note' => 'Delivery']);
    }

    public function test_insufficient_stock_is_reported_as_a_validation_error(): void
    {
        $product = Product::factory()->withStock(2)->create();

        Livewire::actingAs($this->staff())
            ->test(StockMovementForm::class, ['type' => MovementType::Out])
            ->set('product_id', (string) $product->id)
            ->set('quantity', '3')
            ->set('reason', 'sale')
            ->call('save')
            ->assertHasErrors('quantity')
            ->assertSee('Not enough stock');

        $this->assertSame(2, $product->fresh()->quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_form_input_is_validated(): void
    {
        $deleted = Product::factory()->create();
        $deleted->delete();

        Livewire::actingAs($this->staff())
            ->test(StockMovementForm::class, ['type' => MovementType::Out])
            ->set('product_id', (string) $deleted->id)
            ->set('quantity', '1.5')
            ->set('reason', 'restock') // a stock-in reason
            ->set('note', str_repeat('x', 501))
            ->call('save')
            ->assertHasErrors(['product_id', 'quantity', 'reason', 'note']);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_the_movement_type_cannot_be_changed_from_the_browser(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->staff())
            ->test(StockMovementForm::class, ['type' => MovementType::Out])
            ->set('type', 'in');
    }

    public function test_guests_cannot_use_the_component(): void
    {
        Livewire::test(StockMovementForm::class, ['type' => MovementType::In])->assertForbidden();
    }
}
