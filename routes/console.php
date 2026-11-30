<?php

use App\Jobs\RefreshExchangeRate;
use Illuminate\Support\Facades\Schedule;

// Refresh before the cached rate (6 hours) expires.
Schedule::job(new RefreshExchangeRate)->everyFourHours();

// Remove expired Sanctum tokens a day after they expire.
Schedule::command('sanctum:prune-expired --hours=24')->daily();
