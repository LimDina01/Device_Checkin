<?php

use Illuminate\Support\Facades\Schedule;

// Retry MAC lookups for recent check-ins that had none (Meraki can take a minute to see a new IP).
Schedule::command('devices:resolve-macs')->everyFiveMinutes()->withoutOverlapping();
