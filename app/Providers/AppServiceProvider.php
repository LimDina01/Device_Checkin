<?php

namespace App\Providers;

use App\Services\MacLookup\ChainLookup;
use App\Services\MacLookup\MerakiLookup;
use App\Services\MacLookup\RuijieLookup;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ChainLookup::class, function () {
            $config = config('checkin');
            $available = [
                'meraki' => fn () => new MerakiLookup($config['meraki']),
                'ruijie' => fn () => new RuijieLookup($config['ruijie']),
            ];
            $sources = [];
            foreach ($config['lookup_drivers'] as $name) {
                if (isset($available[$name])) {
                    $sources[] = $available[$name]();
                }
            }

            return new ChainLookup($sources);
        });
    }

    public function boot(): void
    {
        // Meraki allows ~10 calls/s per organization; naming uses 2 calls per device, so stay well under.
        RateLimiter::for('meraki-writes', fn () => Limit::perSecond(2));
    }
}
