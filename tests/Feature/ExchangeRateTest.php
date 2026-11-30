<?php

namespace Tests\Feature;

use App\Jobs\RefreshExchangeRate;
use App\Livewire\ProductTable;
use App\Models\Product;
use App\Services\ExchangeRateService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Tests\TestCase;

/** Every HTTP call here is faked. The real API is never contacted. */
class ExchangeRateTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-secret-key';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.exchange_rate.key' => self::KEY]);
    }

    /** A fresh instance, as a new web request would receive. */
    private function service(): ExchangeRateService
    {
        $this->app->forgetScopedInstances();

        return app(ExchangeRateService::class);
    }

    private function fakeSuccess(float $rate = 0.00324): void
    {
        Http::fake(['*' => Http::response([
            'result' => 'success',
            'base_code' => 'LKR',
            'conversion_rates' => ['LKR' => 1, 'USD' => $rate],
        ])]);
    }

    public function test_a_successful_response_is_parsed_and_used_for_conversion(): void
    {
        $this->fakeSuccess();
        $service = $this->service();

        $this->assertSame(0.00324, $service->getRate());
        $this->assertSame(8.1, $service->convert('2500.00'));
    }

    public function test_the_api_key_is_sent_as_a_bearer_token_and_never_in_the_url(): void
    {
        $this->fakeSuccess();

        $this->service()->getRate();

        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer '.self::KEY)
            && $request->url() === 'https://v6.exchangerate-api.com/v6/latest/LKR'
            && ! str_contains($request->url(), self::KEY));
    }

    public function test_the_rate_is_cached(): void
    {
        $this->fakeSuccess();

        $this->assertSame(0.00324, $this->service()->getRate());
        $this->assertSame(0.00324, $this->service()->getRate());

        Http::assertSentCount(1);
        $this->assertTrue(Cache::has($this->service()->key('fresh')));
        $this->assertTrue(Cache::has($this->service()->key('last-known')));
    }

    public function test_the_rate_is_fetched_again_after_the_cache_expires(): void
    {
        $this->fakeSuccess();
        $this->service()->getRate();

        $this->travel(config('services.exchange_rate.cache_hours') + 1)->hours();
        $this->service()->getRate();

        Http::assertSentCount(2);
    }

    public function test_a_page_of_products_makes_only_one_api_request(): void
    {
        $this->fakeSuccess();
        Product::factory()->count(8)->create(['selling_price' => 2500]);

        Livewire::actingAs($this->staff())->test(ProductTable::class)
            ->assertSee('LKR 2,500.00')
            ->assertSee('≈ USD $8.10');

        Http::assertSentCount(1);
    }

    public function test_conversion_never_changes_the_stored_price(): void
    {
        $this->fakeSuccess();
        $product = Product::factory()->create(['selling_price' => 2500]);

        $this->service()->convert($product->selling_price);

        $this->assertSame('2500.00', $product->fresh()->selling_price);
    }

    public function test_the_last_known_rate_is_used_when_the_api_fails(): void
    {
        Http::fakeSequence()
            ->push(['result' => 'success', 'conversion_rates' => ['USD' => 0.0033]])
            ->whenEmpty(Http::response('', 503));

        $this->assertSame(0.0033, $this->service()->getRate());

        $this->travel(config('services.exchange_rate.cache_hours') + 1)->hours();

        $this->assertSame(0.0033, $this->service()->getRate());
    }

    public function test_pages_still_work_in_base_currency_when_the_api_is_down(): void
    {
        Http::fake(['*' => Http::response('Server error', 500)]);
        $product = Product::factory()->create(['selling_price' => 2500]);
        $this->actingAs($this->staff());

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('LKR 2,500.00')
            ->assertDontSee('≈ USD')
            ->assertSee('conversion is currently unavailable');

        $this->app->forgetScopedInstances();
        $this->get(route('products.show', $product))->assertOk()->assertSee('LKR 2,500.00');
    }

    public function test_a_connection_failure_does_not_throw(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->assertNull($this->service()->getRate());
        $this->assertNull($this->service()->convert(100));
    }

    public function test_invalid_responses_are_rejected_and_not_cached(): void
    {
        $invalid = [
            Http::response(['result' => 'error', 'error-type' => 'invalid-key'], 403),
            Http::response(['result' => 'success', 'conversion_rates' => []]),
            Http::response(['result' => 'success', 'conversion_rates' => ['USD' => 'abc']]),
            Http::response(['result' => 'success', 'conversion_rates' => ['USD' => 0]]),
            Http::response('<html>not json</html>'),
        ];

        $sequence = Http::fakeSequence();
        foreach ($invalid as $response) {
            $sequence->pushResponse($response);
        }

        foreach ($invalid as $ignored) {
            Cache::flush();
            $this->assertNull($this->service()->getRate());
            $this->assertFalse(Cache::has($this->service()->key('fresh')));
        }
    }

    public function test_server_errors_are_retried_once_but_client_errors_are_not(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $this->service()->getRate();
        Http::assertSentCount(2);

        Cache::flush();
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response(['result' => 'error', 'error-type' => 'invalid-key'], 403)]);
        $this->service()->getRate();
        Http::assertSentCount(1);
    }

    public function test_after_a_failure_the_api_is_left_alone_for_a_while(): void
    {
        Http::fake(['*' => Http::response(['result' => 'error', 'error-type' => 'quota-reached'], 429)]);

        $this->service()->getRate();
        $this->service()->getRate();
        Http::assertSentCount(1);

        $this->travel(config('services.exchange_rate.failure_cooldown') + 1)->minutes();
        $this->service()->getRate();
        Http::assertSentCount(2);
    }

    public function test_failures_are_logged_without_the_api_key(): void
    {
        Http::fake(['*' => Http::failedConnection('Could not connect using '.self::KEY)]);
        Log::spy();

        $this->service()->getRate();

        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context) => ! str_contains($message.json_encode($context), self::KEY),
        );
    }

    public function test_no_request_is_made_without_an_api_key(): void
    {
        config(['services.exchange_rate.key' => null]);
        Http::fake();

        $this->assertNull($this->service()->getRate());

        Http::assertNothingSent();
    }

    public function test_the_job_refreshes_the_cached_rate(): void
    {
        $this->fakeSuccess(0.0031);
        Cache::put($this->service()->key('fresh'), 0.002, now()->addHour());

        RefreshExchangeRate::dispatchSync();

        $this->assertSame(0.0031, $this->service()->getRate());
    }

    public function test_the_job_does_not_fail_when_the_api_is_down(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        RefreshExchangeRate::dispatchSync();

        $this->assertNull($this->service()->getRate());
    }

    public function test_the_refresh_job_is_scheduled(): void
    {
        $descriptions = collect(app(Schedule::class)->events())->map->description;

        $this->assertTrue($descriptions->contains(RefreshExchangeRate::class));
    }
}
