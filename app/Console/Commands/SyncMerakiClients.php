<?php

namespace App\Console\Commands;

use App\Services\GuestMonitor;
use App\Services\MacLookup\MerakiLookup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Copies Meraki's recent client list (IP -> MAC) into meraki_clients.
 * Runs every minute: a few API calls per minute no matter how many people check in.
 */
class SyncMerakiClients extends Command
{
    protected $signature = 'meraki:sync-clients';

    protected $description = 'Copy recent Meraki clients (IP -> MAC) into the local table.';

    public function handle(): int
    {
        $lock = Cache::lock('meraki-sync-clients', 55);
        if (! $lock->get()) {
            $this->line('Sync already running; skipped.');

            return self::SUCCESS;
        }

        try {
            $config = (array) config('checkin.meraki');
            $meraki = new MerakiLookup($config);

            if (! $meraki->enabled()) {
                $this->warn('Meraki is not configured (MERAKI_API_KEY / MERAKI_NETWORK_IDS); nothing to sync.');

                return self::SUCCESS;
            }

            $failed = false;
            foreach ($config['network_ids'] as $networkId) {
                try {
                    $count = $meraki->syncNetwork($networkId);
                    $this->line("{$networkId}: {$count} clients");
                } catch (Throwable $e) {
                    $failed = true;
                    $this->error("{$networkId}: failed ({$e->getMessage()})");
                }
            }

            $pruned = MerakiLookup::pruneOld();
            $closed = app(GuestMonitor::class)->closeStaleSessions();
            app(GuestMonitor::class)->pruneOldSessions();
            $this->line("Removed {$pruned} rows not seen for a day; closed {$closed} offline guest sessions.");

            return $failed ? self::FAILURE : self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
