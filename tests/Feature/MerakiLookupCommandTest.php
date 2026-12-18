<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MerakiLookupCommandTest extends TestCase
{
    public function test_found_prints_mac_in_both_formats_and_writes_nothing(): void
    {
        Http::fake(['*/networks/N_HQ/clients*' => Http::response([
            ['ip' => '192.168.10.251', 'mac' => 'aa:aa:aa:aa:aa:aa', 'lastSeen' => 1],
            ['ip' => '192.168.10.25', 'mac' => 'F0:18:98:11:22:33', 'lastSeen' => 2, 'ssid' => 'CBVH-Staff',
                'recentDeviceName' => 'AP-2F', 'manufacturer' => 'Apple', 'os' => 'iOS'],
        ])]);

        $this->artisan('meraki:lookup', ['ip' => '192.168.10.25'])
            ->expectsOutputToContain('f0:18:98:11:22:33')
            ->expectsOutputToContain('F0-18-98-11-22-33')
            ->expectsOutputToContain('CBVH-Staff')
            ->assertSuccessful();

        Http::assertNotSent(fn (Request $r) => $r->method() !== 'GET');
    }

    public function test_newest_client_wins_when_ip_was_reused_with_iso_dates(): void
    {
        Http::fake(['*/networks/N_HQ/clients*' => Http::response([
            ['ip' => '172.16.230.39', 'mac' => 'ea:8e:9e:fd:67:b8', 'lastSeen' => '2026-10-14T02:29:08Z'],
            ['ip' => '172.16.230.39', 'mac' => 'e0:e2:58:cd:bd:88', 'lastSeen' => '2026-12-18T02:55:11Z'],
        ])]);

        $this->artisan('meraki:lookup', ['ip' => '172.16.230.39'])
            ->expectsOutputToContain('E0-E2-58-CD-BD-88')
            ->assertSuccessful();
    }

    public function test_not_found_fails(): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->artisan('meraki:lookup', ['ip' => '192.168.10.99'])
            ->expectsOutputToContain('Meraki has no client with IP 192.168.10.99')
            ->assertFailed();
    }

    public function test_not_configured_fails(): void
    {
        config(['checkin.meraki.api_key' => null]);
        Http::fake();

        $this->artisan('meraki:lookup', ['ip' => '192.168.10.25'])
            ->expectsOutputToContain('MERAKI_API_KEY and MERAKI_NETWORK_IDS must be set')
            ->assertFailed();

        Http::assertNothingSent();
    }
}
