<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Base-currency to display-currency rate from ExchangeRate-API.
 *
 * Never throws to callers. In order of preference it returns: the fresh cached
 * rate, a newly fetched rate, the last rate that was ever fetched successfully,
 * or null (the UI then shows base-currency prices only).
 *
 * Bound as "scoped" so that a page listing many products resolves it only once.
 */
class ExchangeRateService
{
    private bool $resolved = false;

    private ?float $rate = null;

    public function getRate(): ?float
    {
        if (! $this->resolved) {
            $this->rate = $this->resolveRate();
            $this->resolved = true;
        }

        return $this->rate;
    }

    /** Convert a base-currency amount. The result is for display and never stored. */
    public function convert(float|string $amount): ?float
    {
        $rate = $this->getRate();

        return $rate === null ? null : round((float) $amount * $rate, 2);
    }

    public function isConfigured(): bool
    {
        return filled(config('services.exchange_rate.key'));
    }

    /**
     * Fetch from the API now, ignoring the fresh cache.
     *
     * @return float|null the new rate, or null if it could not be fetched
     */
    public function refresh(): ?float
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $rate = $this->fetch();

        if ($rate === null) {
            // Back off, so an outage does not make every page wait for a timeout.
            Cache::put($this->key('cooldown'), true, now()->addMinutes(config('services.exchange_rate.failure_cooldown')));

            return null;
        }

        Cache::put($this->key('fresh'), $rate, now()->addHours(config('services.exchange_rate.cache_hours')));
        Cache::forever($this->key('last-known'), $rate);
        Cache::forget($this->key('cooldown'));

        $this->rate = $rate;
        $this->resolved = true;

        return $rate;
    }

    /** Cache keys include the currency pair, so changing config cannot reuse a wrong rate. */
    public function key(string $name): string
    {
        return strtolower("exchange-rate.{$this->from()}-{$this->to()}.{$name}");
    }

    private function resolveRate(): ?float
    {
        $fresh = Cache::get($this->key('fresh'));

        if ($fresh !== null) {
            return (float) $fresh;
        }

        if ($this->isConfigured() && ! Cache::has($this->key('cooldown'))) {
            $fetched = $this->refresh();

            if ($fetched !== null) {
                return $fetched;
            }
        }

        $lastKnown = Cache::get($this->key('last-known'));

        return $lastKnown === null ? null : (float) $lastKnown;
    }

    private function fetch(): ?float
    {
        $config = config('services.exchange_rate');

        try {
            $response = Http::withToken($config['key'])
                ->acceptJson()
                ->connectTimeout($config['timeout'])
                ->timeout($config['timeout'])
                ->retry(
                    $config['attempts'],
                    200,
                    // Retrying a bad key or an exhausted quota cannot help.
                    fn (Throwable $e): bool => $e instanceof ConnectionException
                        || ($e instanceof RequestException && $e->response->serverError()),
                    throw: false,
                )
                ->get(rtrim($config['base_url'], '/').'/latest/'.$this->from());

            $rate = $response->json('conversion_rates.'.$this->to());

            if (! $response->successful() || $response->json('result') !== 'success' || ! is_numeric($rate) || $rate <= 0) {
                Log::warning('ExchangeRate-API returned an unusable response.', [
                    'status' => $response->status(),
                    'error_type' => $response->json('error-type'),
                ]);

                return null;
            }

            return (float) $rate;
        } catch (Throwable $e) {
            // Log the exception class only: messages can echo request details.
            Log::warning('ExchangeRate-API request failed.', ['exception' => $e::class]);

            return null;
        }
    }

    private function from(): string
    {
        return strtoupper(config('shop.currency.base'));
    }

    private function to(): string
    {
        return strtoupper(config('shop.currency.display'));
    }
}
