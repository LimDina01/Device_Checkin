<?php

namespace App\Services\MacLookup;

class LookupResult
{
    public function __construct(
        public readonly string $mac,
        public readonly string $source,
        public readonly ?string $networkId = null,
        public readonly ?string $ssid = null,
        public readonly ?string $apName = null,
        public readonly ?string $manufacturer = null,
        public readonly ?string $os = null,
    ) {}
}
