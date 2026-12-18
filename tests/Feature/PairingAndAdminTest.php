<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\PairingCode;
use App\Models\Person;
use App\Support\TelegramInitData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PairingAndAdminTest extends TestCase
{
    use RefreshDatabase;

    private function person(): Person
    {
        return Person::create(['telegram_id' => 1001, 'telegram_username' => 'sokdara', 'real_name' => 'Sok Dara', 'department' => 'Finance']);
    }

    public function test_pairing_code_adds_a_device_without_telegram(): void
    {
        $this->person();
        $init = TelegramInitData::sign(['id' => 1001, 'first_name' => 'Sok'], config('checkin.telegram_bot_token'));

        // Disabled by default unless explicitly allowed.
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.10.25'])
            ->postJson('/api/pairing-code', ['initData' => $init])
            ->assertForbidden();

        config(['checkin.allow_pairing_code' => true]);
        Http::fake([
            'https://api.meraki.com/api/v1/networks/N_HQ/clients?*' => Http::response([['id' => 'k', 'mac' => '00:11:22:33:44:55', 'ip' => '192.168.20.5']]),
            'https://api.meraki.com/api/v1/networks/N_HQ/clients/*/policy' => Http::response(['devicePolicy' => 'Normal']),
            'https://api.meraki.com/api/v1/networks/N_HQ/clients/provision' => Http::response([], 201),
        ]);

        $code = $this->withServerVariables(['REMOTE_ADDR' => '192.168.10.25'])
            ->postJson('/api/pairing-code', ['initData' => $init])->assertOk()->json('code');
        $this->assertSame(6, strlen($code));

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.20.5'])
            ->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)')
            ->post('/pair', ['code' => strtolower($code)])
            ->assertOk()->assertSee('saved for Sok Dara');

        $device = Device::sole();
        $this->assertSame('00:11:22:33:44:55', $device->mac);
        $this->assertSame('Windows PC', $device->label);
        $this->assertSame('pairing', \App\Models\Checkin::sole()->via);

        // single use
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.20.6'])
            ->post('/pair', ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_expired_code_is_refused(): void
    {
        $p = $this->person();
        PairingCode::create(['person_id' => $p->id, 'code' => 'ABC234', 'expires_at' => now()->subMinute()]);

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.20.5'])
            ->post('/pair', ['code' => 'ABC234'])->assertSessionHasErrors('code');
        $this->assertSame(0, Device::count());
    }

    public function test_admin_lists_and_searches_devices_and_exports_csv(): void
    {
        $p = $this->person();
        Device::create(['person_id' => $p->id, 'mac' => 'f0:18:98:11:22:33', 'last_ip' => '192.168.10.25', 'label' => 'iPhone', 'last_seen_at' => now()]);
        $q = Person::create(['telegram_id' => 2002, 'real_name' => 'Chan Vanna']);
        Device::create(['person_id' => $q->id, 'last_ip' => '192.168.10.26', 'label' => 'Android phone', 'last_seen_at' => now()]);

        $this->get('/admin')->assertOk()->assertSee('Sok Dara')->assertSee('Chan Vanna')->assertSee('pending');
        $this->get('/admin?q=f0:18')->assertOk()->assertSee('Sok Dara')->assertDontSee('Chan Vanna');
        $this->get('/admin?q=finance')->assertOk()->assertSee('Sok Dara')->assertDontSee('Chan Vanna');

        $csv = $this->get('/admin/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('f0:18:98:11:22:33', $csv);
        $this->assertStringContainsString('Chan Vanna', $csv);
    }

    public function test_mini_app_page_loads(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('telegram-web-app.js', false)
            ->assertDontSee('Get a code')
            ->assertDontSee('Change my name / department');
    }

    public function test_admin_can_toggle_meraki_sync_mode_and_sync_now(): void
    {
        $this->assertTrue(\App\Services\MacLookup\MerakiLookup::autoSyncEnabled());

        $this->post('/admin/sync-mode', ['mode' => 'manual'])
            ->assertRedirect('/admin')
            ->assertSessionHas('status');

        $this->assertFalse(\App\Services\MacLookup\MerakiLookup::autoSyncEnabled());
        $this->get('/admin')->assertOk()->assertSee('Manual')->assertSee('Switch to Auto');

        Http::fake([
            'https://api.meraki.com/api/v1/networks/N_HQ/clients?*' => Http::response([
                ['id' => 'c1', 'mac' => 'aa:bb:cc:dd:ee:ff', 'ip' => '192.168.10.50', 'ssid' => 'CBVH-Staff', 'lastSeen' => 1800000000],
            ]),
        ]);

        $this->post('/admin/sync-now')
            ->assertRedirect('/admin')
            ->assertSessionHas('status');

        $this->assertSame(1, \App\Models\MerakiClient::count());

        $this->post('/admin/sync-mode', ['mode' => 'auto'])
            ->assertRedirect('/admin');

        $this->assertTrue(\App\Services\MacLookup\MerakiLookup::autoSyncEnabled());
    }
}
