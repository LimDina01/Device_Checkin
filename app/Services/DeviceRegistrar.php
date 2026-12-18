<?php

namespace App\Services;

use App\Jobs\NameDeviceInMeraki;
use App\Models\Checkin;
use App\Models\Device;
use App\Models\Person;
use App\Services\MacLookup\ChainLookup;
use App\Services\MacLookup\LookupResult;
use Illuminate\Support\Facades\DB;

/**
 * Records "this person is using this device right now".
 * MAC is the device's identity; when no MAC is found yet the device is
 * kept by person + IP and marked "MAC pending".
 */
class DeviceRegistrar
{
    public function __construct(private ChainLookup $lookup) {}

    public function record(Person $person, string $ip, ?string $platform, ?string $userAgent, string $via): Device
    {
        $result = $this->lookup->lookup($ip);
        $now = now();

        $device = DB::transaction(function () use ($person, $ip, $platform, $userAgent, $via, $result, $now) {
            $device = null;
            if ($result) {
                // Same MAC seen before (maybe under another person): it's the same device, move it.
                $device = Device::where('mac', $result->mac)->first();
            }
            if (! $device) {
                $device = Device::where('person_id', $person->id)
                    ->whereNull('mac')
                    ->where('last_ip', $ip)
                    ->first();
            }

            $device ??= new Device(['first_seen_at' => $now]);
            $ownerChanged = $device->exists && $device->person_id !== $person->id;

            $device->fill([
                'person_id' => $person->id,
                'last_ip' => $ip,
                'platform' => $platform ?: $device->platform,
                'label' => self::label($platform, $userAgent) ?? $device->label,
                'user_agent' => $userAgent,
                'last_seen_at' => $now,
            ]);
            if ($result) {
                $this->applyLookup($device, $result);
            }
            if ($ownerChanged) {
                $device->named_in_controller_at = null;
            }
            $device->save();

            Checkin::create([
                'person_id' => $person->id,
                'device_id' => $device->id,
                'ip' => $ip,
                'mac' => $device->mac,
                'platform' => $platform,
                'user_agent' => $userAgent,
                'via' => $via,
            ]);

            return $device;
        });

        $this->nameInController($device, $person);

        return $device;
    }

    /** Try again to find the MAC for a device that was saved without one. */
    public function resolvePending(Device $device): bool
    {
        $result = $this->lookup->lookup($device->last_ip);
        if (! $result) {
            return false;
        }

        $existing = Device::where('mac', $result->mac)->where('id', '!=', $device->id)->first();
        if ($existing) {
            // Already known under that MAC: keep the newer owner on the existing row.
            $existing->fill(['person_id' => $device->person_id, 'last_ip' => $device->last_ip, 'last_seen_at' => $device->last_seen_at]);
            $this->applyLookup($existing, $result);
            $existing->save();
            $device->checkins()->update(['device_id' => $existing->id, 'mac' => $result->mac]);
            $device->delete();
            $this->nameInController($existing, $existing->person);

            return true;
        }

        $this->applyLookup($device, $result);
        $device->save();
        $device->checkins()->whereNull('mac')->update(['mac' => $result->mac]);
        $this->nameInController($device, $device->person);

        return true;
    }

    private function applyLookup(Device $device, LookupResult $r): void
    {
        $device->fill([
            'mac' => $r->mac,
            'lookup_source' => $r->source,
            'network_id' => $r->networkId,
            'ssid' => $r->ssid,
            'ap_name' => $r->apName,
            'manufacturer' => $r->manufacturer,
            'os' => $r->os,
        ]);
    }

    /** Queue the name write (throttled job) instead of calling the controller during the check-in. */
    private function nameInController(Device $device, Person $person): void
    {
        if (! $device->mac || ! $device->lookup_source || ! $this->lookup->source($device->lookup_source)) {
            return;
        }
        $device->naming_note = 'queued';
        $device->save();

        NameDeviceInMeraki::dispatch($device->id);

        // With the sync queue (tests, quick local runs) the job has already run: show its result.
        $device->refresh();
    }

    public static function label(?string $platform, ?string $userAgent): ?string
    {
        $ua = strtolower((string) $userAgent);

        return match (true) {
            $platform === 'ios', str_contains($ua, 'iphone') => 'iPhone',
            str_contains($ua, 'ipad') => 'iPad',
            $platform === 'android', str_contains($ua, 'android') => 'Android phone',
            $platform === 'macos', str_contains($ua, 'mac os') => 'Mac',
            str_contains($ua, 'windows') => 'Windows PC',
            $platform === 'tdesktop' => 'Computer (Telegram Desktop)',
            str_contains($ua, 'linux') => 'Linux PC',
            default => null,
        };
    }
}
