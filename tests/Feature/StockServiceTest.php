<?php

namespace Tests\Feature;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use App\Events\StockMovementRecorded;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\StockOperationException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): StockService
    {
        return app(StockService::class);
    }

    public function test_stock_in_increases_quantity_and_creates_a_movement(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $user = $this->staff();

        $result = $this->service()->stockIn($product, $user, 5, MovementReason::Restock, 'Delivery');

        $this->assertSame([10, 15], [$result->previousQuantity, $result->newQuantity]);
        $this->assertSame(15, $product->fresh()->quantity);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'in',
            'reason' => 'restock',
            'quantity' => 5,
            'note' => 'Delivery',
        ]);
        $this->assertNotNull($result->movement->created_at);
    }

    public function test_stock_out_decreases_quantity_and_creates_a_movement(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $result = $this->service()->stockOut($product, $this->staff(), 4, MovementReason::Damage);

        $this->assertSame(6, $product->fresh()->quantity);
        $this->assertSame(MovementType::Out, $result->movement->type);
        $this->assertSame(MovementReason::Damage, $result->movement->reason);
        $this->assertNull($result->movement->note);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_the_movement_records_the_user_who_performed_it(): void
    {
        $user = $this->staff();

        $result = $this->service()->stockIn(Product::factory()->create(), $user, 1, MovementReason::Restock);

        $this->assertTrue($result->movement->fresh()->user->is($user));
        $this->assertTrue($user->stockMovements()->sole()->is($result->movement));
    }

    public function test_all_available_stock_can_be_removed(): void
    {
        $product = Product::factory()->withStock(3)->create();

        $this->service()->stockOut($product, $this->staff(), 3, MovementReason::Sale);

        $this->assertSame(0, $product->fresh()->quantity);
    }

    public function test_stock_out_cannot_exceed_available_stock(): void
    {
        $product = Product::factory()->withStock(3)->create();

        try {
            $this->service()->stockOut($product, $this->staff(), 4, MovementReason::Sale);
            $this->fail('Expected InsufficientStockException.');
        } catch (InsufficientStockException $e) {
            $this->assertSame(3, $e->available);
            $this->assertSame(4, $e->requested);
        }

        $this->assertSame(3, $product->fresh()->quantity, 'Stock must never become negative.');
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_a_stale_model_instance_cannot_oversell(): void
    {
        $product = Product::factory()->withStock(5)->create();
        $stale = Product::query()->find($product->id); // still believes there are 5

        $this->service()->stockOut($product, $this->staff(), 5, MovementReason::Sale);

        $this->expectException(InsufficientStockException::class);

        try {
            $this->service()->stockOut($stale, $this->staff(), 1, MovementReason::Sale);
        } finally {
            $this->assertSame(0, $product->fresh()->quantity);
        }
    }

    public function test_the_quantity_update_is_rolled_back_if_the_movement_cannot_be_saved(): void
    {
        Event::fake([StockMovementRecorded::class]);
        $product = Product::factory()->withStock(10)->create();
        $user = $this->staff();

        // Force the second write inside the transaction to fail.
        StockMovement::creating(function (): never {
            throw new RuntimeException('Simulated failure while saving the movement.');
        });

        try {
            $this->service()->stockOut($product, $user, 4, MovementReason::Sale);
            $this->fail('Expected the simulated failure.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Simulated failure', $e->getMessage());
        }

        $this->assertSame(10, $product->fresh()->quantity);
        $this->assertDatabaseCount('stock_movements', 0);
        Event::assertNotDispatched(StockMovementRecorded::class);
    }

    public function test_the_product_row_is_locked_for_update(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $user = $this->staff();
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = strtolower($query->sql);
        });

        $this->service()->stockOut($product, $user, 1, MovementReason::Sale);

        $this->assertNotEmpty(array_filter($queries, fn (string $sql) => str_contains($sql, 'products') && str_ends_with($sql, 'for update')));
    }

    public function test_quantity_must_be_positive(): void
    {
        $product = Product::factory()->withStock(10)->create();

        foreach ([0, -3] as $quantity) {
            try {
                $this->service()->stockOut($product, $this->staff(), $quantity, MovementReason::Sale);
                $this->fail("Quantity {$quantity} should be rejected.");
            } catch (StockOperationException) {
                $this->assertSame(10, $product->fresh()->quantity);
            }
        }

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_the_reason_must_match_the_movement_type(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->expectException(StockOperationException::class);

        $this->service()->stockIn($product, $this->staff(), 1, MovementReason::Sale);
    }

    public function test_inactive_users_cannot_record_movements(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $user = $this->staff();
        $user->deactivate();

        $this->expectException(StockOperationException::class);

        $this->service()->stockIn($product, $user, 1, MovementReason::Restock);
    }

    public function test_movements_are_permanent(): void
    {
        $movement = StockMovement::factory()->create(['quantity' => 5]);

        try {
            $movement->update(['quantity' => 50]);
            $this->fail('Updating a movement should be refused.');
        } catch (LogicException) {
            $this->assertDatabaseHas('stock_movements', ['id' => $movement->id, 'quantity' => 5]);
        }

        $this->expectException(LogicException::class);

        $movement->delete();
    }

    public function test_an_event_is_dispatched_after_a_successful_movement(): void
    {
        Event::fake([StockMovementRecorded::class]);
        $product = Product::factory()->withStock(10)->create();

        $this->service()->stockOut($product, $this->staff(), 2, MovementReason::Sale);

        Event::assertDispatched(
            StockMovementRecorded::class,
            fn (StockMovementRecorded $event) => $event->previousQuantity === 10 && $event->newQuantity === 8,
        );
    }

    public function test_the_listener_logs_identifiers_but_not_the_note(): void
    {
        $product = Product::factory()->withStock(10, threshold: 9)->create();
        $user = $this->staff();
        Log::spy();

        $this->service()->stockOut($product, $user, 2, MovementReason::Sale, 'private customer detail');

        Log::shouldHaveReceived('info')->once()->withArgs(
            fn (string $message, array $context) => $context['product_id'] === $product->id
                && $context['new_quantity'] === 8
                && ! str_contains(json_encode($context), 'private customer detail'),
        );
        Log::shouldHaveReceived('notice')->once(); // now at or below the threshold
    }
}
