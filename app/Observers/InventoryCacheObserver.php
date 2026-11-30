<?php

namespace App\Observers;

use App\Services\InventoryStatsService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Database\Eloquent\Model;

/**
 * Flushes cached dashboard counts when products or categories change. Runs
 * after the surrounding transaction commits so stale data is never re-cached.
 */
class InventoryCacheObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private readonly InventoryStatsService $stats) {}

    public function saved(Model $model): void
    {
        $this->stats->flush();
    }

    public function deleted(Model $model): void
    {
        $this->stats->flush();
    }

    public function restored(Model $model): void
    {
        $this->stats->flush();
    }
}
