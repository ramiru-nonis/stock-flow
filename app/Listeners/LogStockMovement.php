<?php

namespace App\Listeners;

use App\Events\StockMovementRecorded;
use Illuminate\Support\Facades\Log;

class LogStockMovement
{
    /**
     * Logs identifiers only. Free-text notes and personal details stay out of
     * log files; the database audit record holds the full detail.
     */
    public function handle(StockMovementRecorded $event): void
    {
        $movement = $event->movement;

        Log::info('Stock movement recorded.', [
            'movement_id' => $movement->id,
            'product_id' => $movement->product_id,
            'user_id' => $movement->user_id,
            'type' => $movement->type->value,
            'reason' => $movement->reason->value,
            'quantity' => $movement->quantity,
            'previous_quantity' => $event->previousQuantity,
            'new_quantity' => $event->newQuantity,
        ]);

        if ($movement->product->isLowStock()) {
            Log::notice('Product is at or below its low-stock threshold.', [
                'product_id' => $movement->product_id,
                'quantity' => $event->newQuantity,
                'threshold' => $movement->product->low_stock_threshold,
            ]);
        }
    }
}
