<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Person;
use App\Support\TelegramInitData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function initData(array $user = []): string
    {
        return TelegramInitData::sign($user + ['id' => 1001, 'first_name' => 'Sok', 'last_name' => 'Dara', 'username' => 'sokdara'], config('checkin.telegram_bot_token'));
    }

    private function fromIp(string $ip): static
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip]);
    }

    private array $meraki = [];

    private bool $merakiFaked = false;

    /** Meraki knows $ip as $mac; current policy $policy. Can be called again to change the answer. */
    private function fakeMeraki(string $ip, ?string $mac, string $policy = 'Normal', ?string $groupId = null): void
    {
        $this->meraki = compact('ip', 'mac', 'policy', 'groupId');
        if ($this->merakiFaked) {
            return;
        }
        $this->merakiFaked = true;

        Http::fake(function (Request $request) {
            $m = $this->meraki;
            $url = $request->url();
            if (str_contains($url, '/clients/provision')) {
                return Http::response(['clients' => []], 201);
            }
            if (str_contains($url, '/policy')) {
                return Http::response(['mac' => $m['mac'], 'devicePolicy' => $m['policy'], 'groupPolicyId' => $m['groupId']]);
            }
            if (str_contains($url, 'networks/N_HQ/clients?')) {
                return Http::response($m['mac'] ? [
                    // partial ip match noise: must be ignored
                    ['id' => 'k0', 'mac' => 'aa:aa:aa:aa:aa:aa', 'ip' => $m['ip'].'0', 'lastSeen' => 1800000000],
                    ['id' => 'k1', 'mac' => strtoupper($m['mac']), 'ip' => $m['ip'], 'ssid' => 'CBVH-Staff', 'recentDeviceName' => 'CBVH-PP-F2-AP01',
                        'manufacturer' => 'Apple', 'os' => 'iOS', 'lastSeen' => 1800000000],
                ] : []);
            }

            return Http::response('unexpected '.$url, 500);
        });
    }

    public function test_first_registration_saves_person_device_mac_and_names_it_in_meraki(): void
    {
        $this->fakeMeraki('192.168.10.25', 'f0:18:98:11:22:33');

        $this->fromIp('192.168.10.25')
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X)')
            ->postJson('/api/register', ['initData' => $this->initData(), 'platform' => 'ios', 'real_name' => 'Sok Dara', 'department' => 'Finance'])
            ->assertOk()
            ->assertJsonPath('device.mac', 'f0:18:98:11:22:33')
            ->assertJsonPath('device.label', 'iPhone')
            ->assertJsonPath('person.real_name', 'Sok Dara');

        $person = Person::sole();
        $this->assertSame(1001, $person->telegram_id);
        $this->assertSame('sokdara', $person->telegram_username);

        $device = Device::sole();
        $this->assertSame('f0:18:98:11:22:33', $device->mac);
        $this->assertSame('CBVH-PP-F2-AP01', $device->ap_name);
        $this->assertNotNull($device->named_in_controller_at);
        $this->assertDatabaseCount('checkins', 1);

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/clients/provision')
            && $r['clients'][0]['mac'] === 'f0:18:98:11:22:33'
            && $r['clients'][0]['name'] === 'Sok Dara (@sokdara) - Finance'
            && $r['devicePolicy'] === 'Normal');
    }

    public function test_naming_keeps_existing_vip_allow_list_and_group_policy(): void
    {
        $this->fakeMeraki('192.168.10.30', 'f0:18:98:00:00:01', 'Whitelisted');
        $this->fromIp('192.168.10.30')->postJson('/api/register', ['initData' => $this->initData(), 'real_name' => 'Boss'])->assertOk();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/provision') && $r['devicePolicy'] === 'Allowed');

        $this->fakeMeraki('192.168.10.31', 'f0:18:98:00:00:02', 'Group policy', '101');
        $this->fromIp('192.168.10.31')->postJson('/api/checkin', ['initData' => $this->initData()])->assertOk();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/provision') && $r['devicePolicy'] === 'Group policy' && $r['groupPolicyId'] === '101');
    }

    public function test_unknown_policy_is_left_alone(): void
    {
        $this->fakeMeraki('192.168.10.32', 'f0:18:98:00:00:03', 'Different policies by SSID');

        $this->fromIp('192.168.10.32')->postJson('/api/register', ['initData' => $this->initData(), 'real_name' => 'Sok Dara'])->assertOk();

        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/provision'));
        $this->assertStringStartsWith('skipped', Device::sole()->naming_note);
        $this->assertNull(Device::sole()->named_in_controller_at);
    }

    public function test_second_device_only_needs_one_tap_and_belongs_to_same_person(): void
    {
        $this->fakeMeraki('192.168.10.25', 'f0:18:98:11:22:33');
        $this->fromIp('192.168.10.25')->postJson('/api/register', ['initData' => $this->initData(), 'platform' => 'ios', 'real_name' => 'Sok Dara'])->assertOk();

        $this->fakeMeraki('192.168.10.40', '3c:22:fb:44:55:66');
        $this->fromIp('192.168.10.40')
            ->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)')
            ->postJson('/api/checkin', ['initData' => $this->initData(), 'platform' => 'tdesktop'])
            ->assertOk()
            ->assertJsonCount(2, 'person.devices');

        $this->assertSame(1, Person::count());
        $this->assertSame(['3c:22:fb:44:55:66', 'f0:18:98:11:22:33'], Device::orderBy('mac')->pluck('mac')->all());
    }

    public function test_same_mac_next_day_with_new_ip_updates_the_same_device(): void
    {
        $this->fakeMeraki('192.168.10.25', 'f0:18:98:11:22:33');
        $this->fromIp('192.168.10.25')->postJson('/api/register', ['initData' => $this->initData(), 'real_name' => 'Sok Dara'])->assertOk();

        $this->fakeMeraki('192.168.10.77', 'f0:18:98:11:22:33');
        $this->fromIp('192.168.10.77')->postJson('/api/checkin', ['initData' => $this->initData()])->assertOk();

        $this->assertSame(1, Device::count());
        $this->assertSame('192.168.10.77', Device::sole()->last_ip);
        $this->assertDatabaseCount('checkins', 2);
    }

    public function test_device_moves_to_new_owner_when_someone_else_registers_it(): void
    {
        $this->fakeMeraki('192.168.10.25', 'f0:18:98:11:22:33');
        $this->fromIp('192.168.10.25')->postJson('/api/register', ['initData' => $this->initData(), 'real_name' => 'Sok Dara'])->assertOk();
        $this->fromIp('192.168.10.25')->postJson('/api/register', ['initData' => $this->initData(['id' => 2002, 'username' => 'other']), 'real_name' => 'Chan Vanna'])->assertOk();

        $this->assertSame('Chan Vanna', Device::sole()->person->real_name);
    }

    public function test_without_mac_device_is_saved_as_pending_then_resolved_by_command(): void
    {
        $this->fakeMeraki('192.168.10.50', null);
        $this->fromIp('192.168.10.50')->postJson('/api/register', ['initData' => $this->initData(), 'real_name' => 'Sok Dara'])
            ->assertOk()->assertJsonPath('device.mac', null);
        $this->assertNull(Device::sole()->mac);

        $this->fakeMeraki('192.168.10.50', '11:22:33:44:55:66');
        $this->artisan('devices:resolve-macs')->expectsOutputToContain('MAC found: 1')->assertSuccessful();

        $this->assertSame('11:22:33:44:55:66', Device::sole()->mac);
        $this->assertSame('11:22:33:44:55:66', \App\Models\Checkin::sole()->mac);
    }

    public function test_meraki_down_still_saves_the_checkin(): void
    {
        Http::fake(['*' => Http::response('oops', 500)]);

        $this->fromIp('192.168.10.60')->postJson('/api/register', ['initData' => $this->initData(), 'real_name' => 'Sok Dara'])->assertOk();

        $this->assertNull(Device::sole()->mac);
    }

    public function test_checkin_before_registering_asks_for_name(): void
    {
        $this->fromIp('192.168.10.25')->postJson('/api/checkin', ['initData' => $this->initData()])
            ->assertStatus(409)->assertJsonPath('error', 'not_registered');
    }

    public function test_fake_telegram_data_is_rejected(): void
    {
        $this->fromIp('192.168.10.25')->postJson('/api/register', ['initData' => 'user=%7B%22id%22%3A1%7D&auth_date=1&hash=abc', 'real_name' => 'Hacker'])
            ->assertStatus(401);
        $this->assertSame(0, Person::count());
    }

    public function test_outside_office_network_is_blocked(): void
    {
        $this->fromIp('8.8.8.8')->postJson('/api/register', ['initData' => $this->initData(), 'real_name' => 'Sok Dara'])
            ->assertStatus(403)->assertJsonPath('error', 'not_office_network')
            ->assertJson(fn ($json) => $json->where('message', fn ($m) => str_contains($m, '8.8.8.8'))->etc());
        $this->fromIp('8.8.8.8')->get('/')->assertStatus(403)->assertSee('office Wi-Fi');
    }

    public function test_session_reports_registration_state(): void
    {
        $this->fromIp('192.168.10.25')->postJson('/api/session', ['initData' => $this->initData()])
            ->assertOk()->assertJsonPath('registered', false)->assertJsonPath('telegram.username', 'sokdara');
    }

    public function test_username_is_required_and_profile_edit_is_locked_by_default(): void
    {
        $noUsernameInit = TelegramInitData::sign(['id' => 3003, 'first_name' => 'Telegram', 'last_name' => 'Nick'], config('checkin.telegram_bot_token'));

        $this->fromIp('192.168.10.25')
            ->postJson('/api/register', ['initData' => $noUsernameInit, 'real_name' => 'True Name'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('username');

        $this->fakeMeraki('192.168.10.25', 'aa:bb:cc:dd:ee:01');
        $this->fromIp('192.168.10.25')
            ->postJson('/api/register', ['initData' => $noUsernameInit, 'real_name' => 'True Name', 'username' => '@truename'])
            ->assertOk();

        $person = Person::where('telegram_id', 3003)->firstOrFail();
        $this->assertSame('Telegram', $person->telegram_first_name);
        $this->assertSame('Nick', $person->telegram_last_name);
        $this->assertSame('truename', $person->telegram_username);
        $this->assertSame('True Name', $person->real_name);

        $this->fromIp('192.168.10.25')
            ->postJson('/api/register', ['initData' => $noUsernameInit, 'real_name' => 'Other Name', 'username' => 'truename'])
            ->assertForbidden();
    }
}
