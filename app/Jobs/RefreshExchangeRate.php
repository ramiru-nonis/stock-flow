<?php

namespace App\Jobs;

use App\Services\ExchangeRateService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Warms the exchange-rate cache in the background. It is an optimisation only:
 * without a queue worker or scheduler, ExchangeRateService fetches on demand.
 */
class RefreshExchangeRate implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    /** Releases the uniqueness lock even if a worker dies mid-job. */
    public int $uniqueFor = 600;

    public function handle(ExchangeRateService $exchangeRates): void
    {
        if (! $exchangeRates->isConfigured()) {
            return; // Nothing to retry until a key is configured.
        }

        if ($exchangeRates->refresh() === null) {
            $this->release(300);
        }
    }
}
