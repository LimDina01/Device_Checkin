<?php

namespace App\Console\Commands;

use App\Services\MacLookup\MerakiLookup;
use Illuminate\Console\Command;

/**
 * Read-only check: ask Meraki which MAC currently has an IP.
 * Writes nothing to Meraki or the database.
 */
class MerakiLookupCommand extends Command
{
    protected $signature = 'meraki:lookup {ip : The private IP to look up, e.g. 192.168.10.25}';

    protected $description = 'Ask Meraki which device (MAC) has this IP right now (read-only).';

    public function handle(): int
    {
        $config = (array) config('checkin.meraki');
        $meraki = new MerakiLookup($config);

        if (! $meraki->enabled()) {
            $this->error('MERAKI_API_KEY and MERAKI_NETWORK_IDS must be set in .env (then run php artisan config:clear)');

            return self::FAILURE;
        }

        $ip = (string) $this->argument('ip');
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            $this->error("\"{$ip}\" is not a valid IP address.");

            return self::FAILURE;
        }

        // Always ask Meraki live (not the local copy) and store nothing: this is a pure diagnostic.
        $result = $meraki->lookupLive($ip, store: false);

        if (! $result) {
            $timespan = (int) ($config['timespan'] ?? 3600);
            $networks = implode(', ', $config['network_ids'] ?? []);
            $this->error("Meraki has no client with IP {$ip} in the last {$timespan} seconds (networks: {$networks})");
            $this->line('Hint: the device must be connected through Meraki Wi-Fi or Meraki switches and have been active recently. Check the Meraki Dashboard > Clients list for this IP.');

            return self::FAILURE;
        }

        $this->table(['Field', 'Value'], [
            ['MAC', $result->mac],
            ['MAC (Windows format)', strtoupper(str_replace(':', '-', $result->mac))],
            ['Network', $result->networkId ?? '-'],
            ['SSID', $result->ssid ?? '-'],
            ['AP', $result->apName ?? '-'],
            ['Manufacturer', $result->manufacturer ?? '-'],
            ['OS', $result->os ?? '-'],
        ]);

        return self::SUCCESS;
    }
}
