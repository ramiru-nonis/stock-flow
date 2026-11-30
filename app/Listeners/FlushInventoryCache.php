<?php

namespace App\Listeners;

use App\Events\StockMovementRecorded;
use App\Services\InventoryStatsService;

class FlushInventoryCache
{
    public function __construct(private readonly InventoryStatsService $stats) {}

    public function handle(StockMovementRecorded $event): void
    {
        $this->stats->flush();
    }
}
