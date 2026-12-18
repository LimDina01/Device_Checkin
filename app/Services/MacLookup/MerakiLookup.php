<?php

namespace App\Services\MacLookup;

use App\Models\Device;
use App\Models\Person;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cisco Meraki Dashboard API v1.
 * - GET  /networks/{id}/clients?ip=...           -> find the MAC for an IP
 * - GET  /networks/{id}/clients/{mac}/policy     -> read the current policy
 * - POST /networks/{id}/clients/provision        -> set the client name (keeping the policy)
 */
class MerakiLookup implements MacLookup
{
    /** Policies we can safely send back unchanged when renaming. */
    private const POLICY_MAP = [
        'normal' => 'Normal',
        'allowed' => 'Allowed',
        'whitelisted' => 'Allowed',
        'blocked' => 'Blocked',
        'group policy' => 'Group policy',
        'per connection' => 'Per connection',
    ];

    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'meraki';
    }

    public function enabled(): bool
    {
        return ! empty($this->config['api_key']) && ! empty($this->config['network_ids']);
    }

    public function lookup(string $ip): ?LookupResult
    {
        if (! $this->enabled()) {
            return null;
        }

        foreach ($this->config['network_ids'] as $networkId) {
            try {
                $response = $this->http()->get("networks/{$networkId}/clients", [
                    'ip' => $ip,
                    'timespan' => $this->config['timespan'] ?? 3600,
                    'perPage' => 50,
                ]);
            } catch (Throwable $e) {
                Log::warning('Meraki lookup failed', ['network' => $networkId, 'error' => $e->getMessage()]);

                continue;
            }

            if (! $response->successful()) {
                Log::warning('Meraki lookup HTTP error', ['network' => $networkId, 'status' => $response->status()]);

                continue;
            }

            // The ip filter is a partial match (192.168.1.1 also matches .10), so keep exact matches only.
            $match = collect($response->json() ?? [])
                ->filter(fn ($c) => is_array($c) && ($c['ip'] ?? null) === $ip && ! empty($c['mac']))
                ->sortByDesc(fn ($c) => self::timestamp($c['lastSeen'] ?? null))
                ->first();

            if ($match) {
                return new LookupResult(
                    mac: strtolower($match['mac']),
                    source: 'meraki',
                    networkId: $networkId,
                    ssid: $match['ssid'] ?? null,
                    apName: $match['recentDeviceName'] ?? null,
                    manufacturer: $match['manufacturer'] ?? null,
                    os: $match['os'] ?? null,
                );
            }
        }

        return null;
    }

    public function nameClient(Device $device, Person $person): ?string
    {
        if (! $this->enabled() || empty($this->config['write_names']) || ! $device->mac || ! $device->network_id) {
            return null;
        }

        $networkId = $device->network_id;

        try {
            // Read the current policy first so renaming never removes an Allow list / block / group policy.
            $policy = $this->http()->get("networks/{$networkId}/clients/".urlencode($device->mac).'/policy');
            if (! $policy->successful()) {
                return 'skipped: could not read policy (HTTP '.$policy->status().')';
            }

            $current = strtolower(trim((string) $policy->json('devicePolicy', 'Normal')));
            $mapped = self::POLICY_MAP[$current] ?? null;
            if ($mapped === null) {
                // e.g. "Different policies by SSID": leave it alone and name it by hand.
                return 'skipped: policy "'.$policy->json('devicePolicy').'" kept, name not written';
            }

            $body = [
                'clients' => [['mac' => $device->mac, 'name' => $person->controllerName()]],
                'devicePolicy' => $mapped,
            ];
            if ($mapped === 'Group policy') {
                $groupId = $policy->json('groupPolicyId');
                if (! $groupId) {
                    return 'skipped: group policy without id';
                }
                $body['groupPolicyId'] = (string) $groupId;
            }

            $response = $this->http()->post("networks/{$networkId}/clients/provision", $body);

            return $response->successful()
                ? 'named (policy kept: '.$mapped.')'
                : 'failed: HTTP '.$response->status();
        } catch (Throwable $e) {
            Log::warning('Meraki naming failed', ['mac' => $device->mac, 'error' => $e->getMessage()]);

            return 'failed: '.class_basename($e);
        }
    }

    /** Meraki gives lastSeen as an ISO date ("2026-12-18T02:55:11Z"); older APIs used epoch seconds. */
    private static function timestamp(mixed $value): int
    {
        if (is_numeric($value)) {
            return (int) $value;
        }

        return is_string($value) ? (int) strtotime($value) : 0;
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim($this->config['base_url'], '/').'/')
            ->withToken($this->config['api_key'])
            ->acceptJson()
            ->timeout($this->config['timeout'] ?? 8)
            ->retry(2, 1000, fn ($e, $request) => $e instanceof \Illuminate\Http\Client\RequestException
                && $e->response?->status() === 429, throw: false);
    }
}
