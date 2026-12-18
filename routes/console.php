<?php

use App\Services\MacLookup\MerakiLookup;
use Illuminate\Support\Facades\Schedule;

// Copy Meraki's client list (IP -> MAC) locally so check-ins don't each call the Meraki API.
Schedule::command('meraki:sync-clients')
    ->everyMinute()
    ->withoutOverlapping()
    ->when(fn () => MerakiLookup::autoSyncEnabled());

// Retry MAC lookups for recent check-ins that had none (Meraki can take a minute to see a new IP).
Schedule::command('devices:resolve-macs')->everyFiveMinutes()->withoutOverlapping();
