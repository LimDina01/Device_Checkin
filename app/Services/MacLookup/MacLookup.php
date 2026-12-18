<?php

namespace App\Services\MacLookup;

use App\Models\Device;
use App\Models\Person;

/**
 * A place that can tell us which MAC address currently has an IP
 * (Meraki Dashboard, Ruijie, DHCP server...).
 */
interface MacLookup
{
    public function name(): string;

    public function lookup(string $ip): ?LookupResult;

    /**
     * Optionally write the owner's name into the controller.
     * Returns a short note on what happened, or null if not supported.
     */
    public function nameClient(Device $device, Person $person): ?string;
}
