<?php

namespace Tests\Feature;

use App\Jobs\NameDeviceInMeraki;
use App\Models\Device;
use App\Models\MerakiClient;
use App\Models\Person;
use App\Services\MacLookup\ChainLookup;
use App\Services\MacLookup\MerakiLookup;
use App\Support\TelegramInitData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class MerakiScaleTest extends TestCase
{
    use RefreshDatabase;

    private function initData(): string
    {
        return TelegramInitData::sign(['id' => 1001, 'first_name' => 'Sok', 'last_name' => 'Dara', 'username' => 'sokdara'], config('checkin.telegram_bot_token'));
    }

    private function meraki(): MerakiLookup
    {
        return new MerakiLookup(config('checkin.meraki'));
    }

    public function test_sync_follows_pagination_and_upserts(): void
    {
        MerakiClient::create(['network_id' => 'N_HQ', 'mac' => 'f0:18:98:11:22:33', 'ip' => '192.168.10.9', 'synced_at' => now()->subMinutes(5)]);
        MerakiClient::create(['network_id' => 'N_HQ', 'mac' => '00:00:00:00:00:01', 'ip' => '192.168.10.1', 'synced_at' => now()->subDays(2)]);

        $next = 'https://api.meraki.com/api/v1/networks/N_HQ/clients?perPage=1000&startingAfter=k1';
        Http::fake(function (Request $r) use ($next) {
            if (str_contains($r->url(), 'startingAfter=k1')) {
                return Http::response([
                    ['id' => 'k2', 'mac' => 'AA:BB:CC:00:00:02', 'ip' => '192.168.10.30', 'lastSeen' => 1800000000],
                    ['id' => 'k3', 'ip' => '192.168.10.31'], // no MAC: ignored
                ]);
            }

            return Http::response([
                ['id' => 'k1', 'mac' => 'F0:18:98:11:22:33', 'ip' => '192.168.10.25', 'ssid' => 'CBVH-Staff', 'lastSeen' => '2026-12-18T02:55:11Z'],
            ], 200, ['Link' => "<{$next}>; rel=next, <https://api.meraki.com/api/v1/networks/N_HQ/clients?endingBefore=z>; rel=last"]);
        });

        $this->artisan('meraki:sync-clients')
            ->expectsOutputToContain('N_HQ: 2 clients')
            ->expectsOutputToContain('Removed 1 rows')
            ->assertSuccessful();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'timespan=300') && str_contains($r->url(), 'perPage=1000'));
        $this->assertSame(2, MerakiClient::count());
        $updated = MerakiClient::where('mac', 'f0:18:98:11:22:33')->sole();
        $this->assertSame('192.168.10.25', $updated->ip);
        $this->assertSame('CBVH-Staff', $updated->ssid);
        $this->assertSame('2026-12-18 02:55:11', $updated->last_seen_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('aa:bb:cc:00:00:02', MerakiClient::where('ip', '192.168.10.30')->sole()->mac);
    }

    public function test_lookup_uses_fresh_local_copy_without_calling_meraki(): void
    {
        Http::fake();
        MerakiClient::create(['network_id' => 'N_HQ', 'mac' => 'aa:aa:aa:aa:aa:aa', 'ip' => '192.168.10.25', 'last_seen_at' => now()->subDays(3), 'synced_at' => now()]);
        MerakiClient::create(['network_id' => 'N_HQ', 'mac' => 'f0:18:98:11:22:33', 'ip' => '192.168.10.25', 'ssid' => 'CBVH-IT', 'last_seen_at' => now(), 'synced_at' => now()]);

        $result = $this->meraki()->lookup('192.168.10.25');

        $this->assertSame('f0:18:98:11:22:33', $result->mac);
        $this->assertSame('CBVH-IT', $result->ssid);
        Http::assertNothingSent();
    }

    public function test_stale_local_copy_falls_back_to_live_call_and_stores_it(): void
    {
        MerakiClient::create(['network_id' => 'N_HQ', 'mac' => 'aa:aa:aa:aa:aa:aa', 'ip' => '192.168.10.25', 'last_seen_at' => now(), 'synced_at' => now()->subMinutes(10)]);
        Http::fake(['*/networks/N_HQ/clients*' => Http::response([
            ['id' => 'k1', 'mac' => 'F0:18:98:11:22:33', 'ip' => '192.168.10.25', 'lastSeen' => '2026-12-18T02:55:11Z'],
        ])]);

        $result = $this->meraki()->lookup('192.168.10.25');

        $this->assertSame('f0:18:98:11:22:33', $result->mac);
        Http::assertSentCount(1);
        $this->assertTrue(MerakiClient::where('mac', 'f0:18:98:11:22:33')->where('synced_at', '>=', now()->subMinute())->exists());
    }

    public function test_registration_queues_the_naming_job(): void
    {
        Queue::fake();
        Http::fake();
        MerakiClient::create(['network_id' => 'N_HQ', 'mac' => 'f0:18:98:11:22:33', 'ip' => '192.168.10.25', 'last_seen_at' => now(), 'synced_at' => now()]);

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.10.25'])
            ->postJson('/api/register', ['initData' => $this->initData(), 'real_name' => 'Sok Dara'])
            ->assertOk()
            ->assertJsonPath('device.mac', 'f0:18:98:11:22:33');

        Queue::assertPushed(NameDeviceInMeraki::class, fn ($job) => $job->deviceId === Device::sole()->id);
        $this->assertSame('queued', Device::sole()->naming_note);
        Http::assertNothingSent(); // lookup came from the local copy, naming is in the queue
    }

    public function test_with_sync_queue_registration_still_names_the_device(): void
    {
        MerakiClient::create(['network_id' => 'N_HQ', 'mac' => 'f0:18:98:11:22:33', 'ip' => '192.168.10.25', 'last_seen_at' => now(), 'synced_at' => now()]);
        Http::fake([
            '*/policy' => Http::response(['devicePolicy' => 'Allowed']),
            '*/clients/provision' => Http::response(['clients' => []], 201),
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.10.25'])
            ->postJson('/api/register', ['initData' => $this->initData(), 'real_name' => 'Sok Dara'])
            ->assertOk();

        $device = Device::sole();
        $this->assertSame('named (policy kept: Allowed)', $device->naming_note);
        $this->assertNotNull($device->named_in_controller_at);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'provision') && $r['devicePolicy'] === 'Allowed');
    }

    public function test_429_on_provision_releases_the_job_for_retry_after(): void
    {
        Sleep::fake();
        $person = Person::create(['telegram_id' => 1001, 'real_name' => 'Sok Dara']);
        $device = Device::create(['person_id' => $person->id, 'mac' => 'f0:18:98:11:22:33', 'last_ip' => '192.168.10.25',
            'lookup_source' => 'meraki', 'network_id' => 'N_HQ', 'naming_note' => 'queued']);
        Http::fake([
            '*/policy' => Http::response(['devicePolicy' => 'Normal']),
            '*/clients/provision' => Http::response(['errors' => ['Too many requests']], 429, ['Retry-After' => '7']),
        ]);

        $job = (new NameDeviceInMeraki($device->id))->withFakeQueueInteractions();
        $job->handle(app(ChainLookup::class));

        $job->assertReleased(delay: 7);
        $this->assertSame('queued', $device->fresh()->naming_note);
        Http::assertSentCount(3); // policy + provision + one in-request retry
    }
}
