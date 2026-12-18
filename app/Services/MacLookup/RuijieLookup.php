<?php

namespace App\Services\MacLookup;

use App\Models\Device;
use App\Models\Person;

/**
 * Placeholder for the Ruijie RG-AP840-L Wi-Fi.
 *
 * How to fill this in depends on how those APs are managed:
 *  - Ruijie Cloud  -> call its Open API client list and match by IP.
 *  - On-site controller / EG gateway -> SNMP or its web API.
 *  - Standalone APs -> read the DHCP server's lease table instead.
 * Until then it finds nothing, and devices on Ruijie Wi-Fi are saved with
 * their IP only ("MAC pending").
 */
class RuijieLookup implements MacLookup
{
    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'ruijie';
    }

    public function lookup(string $ip): ?LookupResult
    {
        return null;
    }

    public function nameClient(Device $device, Person $person): ?string
    {
        return null;
    }
}
