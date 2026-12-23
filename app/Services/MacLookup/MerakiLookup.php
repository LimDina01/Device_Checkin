<?php

namespace App\Services\MacLookup;

use App\Models\Device;
use App\Models\MerakiClient;
use App\Models\Person;
use App\Services\GuestMonitor;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Cisco Meraki Dashboard API v1.
 * - GET  /networks/{id}/clients?timespan=...       -> copied locally every minute (meraki:sync-clients)
 * - GET  /networks/{id}/clients?ip=...             -> live fallback when the local copy has no fresh match
 * - GET  /networks/{id}/clients/{mac}/policy       -> read the current policy
 * - POST /networks/{id}/clients/provision          -> set the client name (keeping the policy)
 *
 * Meraki allows about 10 requests/second per organization, so check-ins read the
 * local copy and naming runs in a throttled queue job (NameDeviceInMeraki).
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

    private const MAX_PAGES = 50;

    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'meraki';
    }

    public function enabled(): bool
    {
        return ! empty($this->config['api_key']) && ! empty($this->config['network_ids']);
    }

    public static function autoSyncEnabled(): bool
    {
        return (bool) Cache::get('meraki.auto_sync', config('checkin.meraki.auto_sync', true));
    }

    public static function setAutoSync(bool $enabled): void
    {
        Cache::forever('meraki.auto_sync', $enabled);
    }

    public static function lastSyncedAt(): ?Carbon
    {
        $ts = MerakiClient::max('synced_at');

        return $ts ? Carbon::parse($ts) : null;
    }

    public function lookup(string $ip): ?LookupResult
    {
        if (! $this->enabled()) {
            return null;
        }

        return $this->lookupLocal($ip) ?? $this->lookupLive($ip);
    }

    /** The local copy, if it was synced recently. No HTTP call. */
    public function lookupLocal(string $ip): ?LookupResult
    {
        $maxAge = (int) ($this->config['cache_max_age'] ?? 180);

        $row = MerakiClient::where('ip', $ip)
            ->whereIn('network_id', $this->config['network_ids'])
            ->where('synced_at', '>=', now()->subSeconds($maxAge))
            ->orderByDesc('last_seen_at')
            ->first();

        return $row ? new LookupResult(
            mac: $row->mac,
            source: 'meraki',
            networkId: $row->network_id,
            ssid: $row->ssid,
            apName: $row->ap_name,
            manufacturer: $row->manufacturer,
            os: $row->os,
        ) : null;
    }

    /** Ask Meraki directly (one call per network until found); keep what we find unless $store is false. */
    public function lookupLive(string $ip, bool $store = true): ?LookupResult
    {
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
                if ($store) {
                    $this->store($networkId, [$match]);
                }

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

    /**
     * Copy every client seen in the last sync_timespan seconds of one network into meraki_clients,
     * following Meraki's "Link: <...>; rel=next" pages. Returns how many clients were stored.
     */
    public function syncNetwork(string $networkId): int
    {
        $count = 0;
        $url = "networks/{$networkId}/clients";
        $query = ['timespan' => $this->config['sync_timespan'] ?? 300, 'perPage' => 1000];

        for ($page = 0; $url && $page < self::MAX_PAGES; $page++) {
            $response = $this->http()->get($url, $query);
            if (! $response->successful()) {
                throw new RuntimeException("HTTP {$response->status()} from Meraki for network {$networkId}");
            }

            $count += $this->store($networkId, (array) ($response->json() ?? []));

            // The next link carries its own query (startingAfter=...). Pass it as the query array:
            // an empty array would make the HTTP client drop the link's query string.
            $url = null;
            if ($next = self::nextLink($response)) {
                $url = strtok($next, '?');
                parse_str((string) parse_url($next, PHP_URL_QUERY), $query);
            }
        }

        return $count;
    }

    /** Remove local rows not refreshed for a day. */
    public static function pruneOld(): int
    {
        return MerakiClient::where('synced_at', '<', now()->subDay())->delete();
    }

    /** @param  array<int, array<string, mixed>>  $clients */
    private function store(string $networkId, array $clients): int
    {
        $now = now();
        $rows = [];
        foreach ($clients as $c) {
            if (! is_array($c) || empty($c['mac'])) {
                continue;
            }
            $seen = self::timestamp($c['lastSeen'] ?? null);
            $mac = strtolower($c['mac']);
            $rows[$mac] = [
                'network_id' => $networkId,
                'client_id' => isset($c['id']) ? (string) $c['id'] : null,
                'mac' => $mac,
                'ip' => $c['ip'] ?? null,
                'ssid' => isset($c['ssid']) ? mb_substr((string) $c['ssid'], 0, 255) : null,
                'ap_name' => isset($c['recentDeviceName']) ? mb_substr((string) $c['recentDeviceName'], 0, 255) : null,
                'manufacturer' => isset($c['manufacturer']) ? mb_substr((string) $c['manufacturer'], 0, 255) : null,
                'os' => isset($c['os']) ? mb_substr((string) $c['os'], 0, 255) : null,
                'description' => isset($c['description']) ? mb_substr((string) $c['description'], 0, 255) : null,
                'last_seen_at' => $seen ? Carbon::createFromTimestamp($seen) : null,
                'synced_at' => $now,
            ];
        }

        foreach (array_chunk(array_values($rows), 200) as $chunk) {
            MerakiClient::upsert($chunk, ['network_id', 'mac'], [
                'client_id', 'ip', 'ssid', 'ap_name', 'manufacturer', 'os', 'description', 'last_seen_at', 'synced_at',
            ]);
        }

        app(GuestMonitor::class)->recordFromSync($rows, $now);

        return count($rows);
    }

    /**
     * Write "Owner name (@username)" as the client name, keeping the current policy.
     *
     * @throws RateLimitedException when Meraki answers 429 (the queue job retries later)
     */
    public function nameClient(Device $device, Person $person): ?string
    {
        if (! $this->enabled() || empty($this->config['write_names']) || ! $device->mac || ! $device->network_id) {
            return null;
        }

        $networkId = $device->network_id;

        try {
            // Read the current policy first so renaming never removes an Allow list / block / group policy.
            $policy = $this->http()->get("networks/{$networkId}/clients/".urlencode($device->mac).'/policy');
            self::throwIfRateLimited($policy);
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
            self::throwIfRateLimited($response);

            return $response->successful()
                ? 'named (policy kept: '.$mapped.')'
                : 'failed: HTTP '.$response->status();
        } catch (RateLimitedException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::warning('Meraki naming failed', ['mac' => $device->mac, 'error' => $e->getMessage()]);

            return 'failed: '.class_basename($e);
        }
    }

    /** Set a client's Meraki policy directly (e.g. Blocked or Normal). */
    public function setClientPolicy(string $networkId, string $mac, string $policy): string
    {
        if (! $this->enabled()) {
            return 'failed: Meraki not configured';
        }

        $response = $this->http()->post("networks/{$networkId}/clients/provision", [
            'clients' => [['mac' => strtolower($mac)]],
            'devicePolicy' => $policy,
        ]);

        return $response->successful() ? 'ok' : 'failed: HTTP '.$response->status();
    }

    private static function throwIfRateLimited(Response $response): void
    {
        if ($response->status() === 429) {
            throw RateLimitedException::fromHeader($response->header('Retry-After'));
        }
    }

    private static function nextLink(Response $response): ?string
    {
        foreach (explode(',', $response->header('Link')) as $part) {
            if (preg_match('/<([^>]+)>\s*;\s*rel="?next"?/i', $part, $m)) {
                return $m[1];
            }
        }

        return null;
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
            // One quick retry on 429, waiting what Meraki asks (Retry-After), capped at 3s so a check-in never hangs.
            ->retry(
                2,
                fn (int $attempt, Throwable $e) => 1000 * min(3, max(1, (int) ($e instanceof RequestException ? $e->response->header('Retry-After') : 1))),
                fn (Throwable $e) => $e instanceof RequestException && $e->response->status() === 429,
                throw: false,
            );
    }
}
