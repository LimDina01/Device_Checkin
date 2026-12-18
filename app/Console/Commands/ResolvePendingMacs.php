<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\DeviceRegistrar;
use Illuminate\Console\Command;

class ResolvePendingMacs extends Command
{
    protected $signature = 'devices:resolve-macs {--minutes=60 : Only devices seen in the last N minutes}';

    protected $description = 'Retry the MAC lookup for devices saved without a MAC (IP must still be fresh).';

    public function handle(DeviceRegistrar $registrar): int
    {
        $found = 0;
        $pending = Device::whereNull('mac')
            ->where('last_seen_at', '>=', now()->subMinutes((int) $this->option('minutes')))
            ->get();

        foreach ($pending as $device) {
            if ($registrar->resolvePending($device)) {
                $found++;
            }
        }

        $this->info("Pending: {$pending->count()}, MAC found: {$found}");

        return self::SUCCESS;
    }
}
