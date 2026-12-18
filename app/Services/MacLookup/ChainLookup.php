<?php

namespace App\Services\MacLookup;

/** Tries each configured source in order and returns the first hit. */
class ChainLookup
{
    /** @param  MacLookup[]  $sources */
    public function __construct(private array $sources) {}

    public function lookup(string $ip): ?LookupResult
    {
        foreach ($this->sources as $source) {
            if ($result = $source->lookup($ip)) {
                return $result;
            }
        }

        return null;
    }

    public function source(string $name): ?MacLookup
    {
        foreach ($this->sources as $source) {
            if ($source->name() === $name) {
                return $source;
            }
        }

        return null;
    }
}
