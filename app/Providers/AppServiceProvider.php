<?php

namespace App\Providers;

use App\Services\ExchangeRateService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance per request / queued job: see ExchangeRateService.
        $this->app->scoped(ExchangeRateService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Outside production, an accidental N+1 query throws instead of
        // passing silently.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Blocks migrate:fresh, db:wipe, etc. against a production database.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn (): Password => $this->app->isProduction()
            ? Password::min(10)->mixedCase()->numbers()->uncompromised()
            : Password::min(8));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        // Slows password guessing against the token endpoint.
        RateLimiter::for('api-login', fn (Request $request) => Limit::perMinute(5)
            ->by(Str::lower((string) $request->string('email')).'|'.$request->ip()));
    }
}
