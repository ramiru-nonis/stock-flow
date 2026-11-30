<?php

namespace App\Services;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use App\Events\StockMovementRecorded;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\StockOperationException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\StockResult;
use Illuminate\Support\Facades\DB;

/**
 * The only code path that changes Product::quantity.
 *
 * Guarantees: the quantity update and the audit record are written in one
 * transaction, the product row is locked while stock is read and written, and
 * stock can never become negative.
 */
class StockService
{
    /** Largest value an unsigned INT column can hold. */
    private const MAX_STOCK = 4_294_967_295;

    private const DEADLOCK_ATTEMPTS = 3;

    public function stockIn(Product $product, User $user, int $quantity, MovementReason $reason, ?string $note = null): StockResult
    {
        return $this->record(MovementType::In, $product, $user, $quantity, $reason, $note);
    }

    public function stockOut(Product $product, User $user, int $quantity, MovementReason $reason, ?string $note = null): StockResult
    {
        return $this->record(MovementType::Out, $product, $user, $quantity, $reason, $note);
    }

    private function record(
        MovementType $type,
        Product $product,
        User $user,
        int $quantity,
        MovementReason $reason,
        ?string $note,
    ): StockResult {
        // Requests are validated before reaching here. These checks protect the
        // rules for every other caller (seeders, commands, future features).
        $this->assertValidRequest($type, $user, $quantity, $reason);

        $note = trim((string) $note) ?: null;

        $result = DB::transaction(function () use ($type, $product, $user, $quantity, $reason, $note): StockResult {
            // SELECT ... FOR UPDATE: concurrent operations on this product wait
            // here until we commit, so none of them can act on a stale quantity.
            // The quantity on the $product instance passed in is never trusted.
            $locked = Product::query()->lockForUpdate()->findOrFail($product->getKey());

            $previous = $locked->quantity;
            $new = $type === MovementType::In ? $previous + $quantity : $previous - $quantity;

            if ($new < 0) {
                throw new InsufficientStockException($quantity, $previous);
            }

            if ($new > self::MAX_STOCK) {
                throw new StockOperationException('That quantity would exceed the maximum stock level.');
            }

            $locked->quantity = $new;
            $locked->save();

            $movement = new StockMovement([
                'type' => $type,
                'reason' => $reason,
                'quantity' => $quantity,
                'note' => $note,
            ]);
            $movement->product()->associate($locked);
            $movement->user()->associate($user);
            $movement->save();

            return new StockResult($movement, $previous, $new);
        }, self::DEADLOCK_ATTEMPTS);

        // Keep the caller's instance accurate without marking it dirty.
        $product->setAttribute('quantity', $result->newQuantity)->syncOriginalAttribute('quantity');

        // The event implements ShouldDispatchAfterCommit: listeners never see a
        // movement that is later rolled back.
        StockMovementRecorded::dispatch($result->movement, $result->previousQuantity, $result->newQuantity);

        return $result;
    }

    private function assertValidRequest(MovementType $type, User $user, int $quantity, MovementReason $reason): void
    {
        if ($quantity < 1) {
            throw new StockOperationException('Quantity must be at least 1.');
        }

        if ($quantity > config('shop.max_movement_quantity')) {
            throw new StockOperationException('Quantity is larger than a single movement allows.');
        }

        if (! $type->allows($reason)) {
            throw new StockOperationException("\"{$reason->label()}\" is not a valid reason for {$type->label()}.", 'reason');
        }

        if (! $user->exists || ! $user->isActive()) {
            throw new StockOperationException('Only an active user can record stock movements.', 'user');
        }
    }
}
