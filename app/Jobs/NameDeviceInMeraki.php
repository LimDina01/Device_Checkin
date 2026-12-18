<?php

namespace App\Jobs;

use App\Models\Device;
use App\Services\MacLookup\ChainLookup;
use App\Services\MacLookup\RateLimitedException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;

/**
 * Writes the owner's name into the controller (Meraki) for one device, in the background,
 * throttled by the "meraki-writes" limiter so a morning rush never exceeds Meraki's API limit.
 */
class NameDeviceInMeraki implements ShouldQueue
{
    use Queueable;

    /** Real errors allowed before giving up (rate-limit waits don't count). */
    public int $maxExceptions = 5;

    public array $backoff = [10, 30, 60, 120];

    public function __construct(public int $deviceId) {}

    /** Waiting for the rate limiter is normal at peak times, so allow retries for a while. */
    public function retryUntil(): \DateTimeInterface
    {
        return now()->addHours(2);
    }

    public function middleware(): array
    {
        return [new RateLimited('meraki-writes')];
    }

    public function handle(ChainLookup $lookup): void
    {
        $device = Device::with('person')->find($this->deviceId);
        if (! $device || ! $device->mac || ! $device->lookup_source || ! $device->person) {
            return;
        }

        $source = $lookup->source($device->lookup_source);
        if (! $source) {
            return;
        }

        try {
            $note = $source->nameClient($device, $device->person);
        } catch (RateLimitedException $e) {
            $this->release($e->retryAfter);

            return;
        }

        $device->naming_note = $note;
        if ($note !== null && str_starts_with($note, 'named')) {
            $device->named_in_controller_at = now();
        }
        $device->save();
    }
}
