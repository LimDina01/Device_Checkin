<?php

namespace Tests\Feature;

use App\Models\GuestDevice;
use App\Models\GuestSession;
use App\Models\User;
use App\Services\GuestMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GuestMonitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_records_guest_sessions_and_closes_stale_ones(): void
    {
        $now = now();
        Http::fake([
            'https://api.meraki.com/api/v1/networks/N_HQ/clients?*' => Http::response([
                [
                    'id' => 'g1',
                    'mac' => 'aa:bb:cc:11:22:33',
                    'ip' => '172.16.250.10',
                    'ssid' => 'CBVH-Guest',
                    'recentDeviceName' => 'CBVH-PP-GF-AP01',
                    'manufacturer' => 'Apple',
                    'os' => 'iOS',
                    'lastSeen' => $now->timestamp,
                ],
                [
                    'id' => 'g2',
                    'mac' => 'aa:bb:cc:11:22:99',
                    'ip' => '172.16.250.99',
                    'ssid' => 'CBVH-Guest',
                    'recentDeviceName' => 'CBVH-SRE-AP01',
                    'lastSeen' => $now->timestamp,
                ],
                [
                    'id' => 's1',
                    'mac' => 'aa:bb:cc:44:55:66',
                    'ip' => '172.16.220.10',
                    'ssid' => 'CBVH-Staff',
                    'recentDeviceName' => 'F2-AP01',
                    'lastSeen' => $now->timestamp,
                ],
            ]),
        ]);

        $this->artisan('meraki:sync-clients')->assertSuccessful();

        $this->assertSame(1, GuestSession::count());
        $session = GuestSession::sole();
        $this->assertSame('aa:bb:cc:11:22:33', $session->mac);
        $this->assertNull($session->ended_at);

        // Make it stale (> 10 min) and close it.
        $session->update(['last_seen_at' => now()->subMinutes(15)]);
        $closed = app(GuestMonitor::class)->closeStaleSessions();
        $this->assertSame(1, $closed);
        $this->assertNotNull($session->fresh()->ended_at);
    }

    public function test_suspicious_detection_labeling_and_meraki_blocking_work(): void
    {
        $this->actingAs(User::factory()->create());
        $now = now();

        // Suspect 1: > 9 hours within 3 days (10h total) + 6 connections today -> matches multiple reasons
        for ($i = 0; $i < 6; $i++) {
            $start = $now->copy()->subMinutes(600 - ($i * 100));
            GuestSession::create([
                'mac' => '11:22:33:44:55:01',
                'network_id' => 'N_HQ',
                'ssid' => 'CBVH-Guest',
                'ip' => '172.16.250.11',
                'ap_name' => 'CBVH-PP-F2-AP02',
                'manufacturer' => 'Apple',
                'os' => 'iOS',
                'started_at' => $start,
                'last_seen_at' => $start->copy()->addMinutes(95),
                'ended_at' => $i === 5 ? null : $start->copy()->addMinutes(95),
            ]);
        }

        // Suspect 2: 6 consecutive days (even with short 20m sessions)
        for ($d = 0; $d < 6; $d++) {
            $dayStart = $now->copy()->subDays($d)->setTime(10, 0);
            GuestSession::create([
                'mac' => '11:22:33:44:55:03',
                'network_id' => 'N_HQ',
                'ssid' => 'CBVH-Guest',
                'ip' => '172.16.250.13',
                'ap_name' => 'CBVH-PP-F2-AP01',
                'started_at' => $dayStart,
                'last_seen_at' => $dayStart->copy()->addMinutes(20),
                'ended_at' => $dayStart->copy()->addMinutes(20),
            ]);
        }

        // Normal customer: 45 minutes today
        GuestSession::create([
            'mac' => '11:22:33:44:55:02',
            'network_id' => 'N_HQ',
            'ssid' => 'CBVH-Guest',
            'ip' => '172.16.250.12',
            'ap_name' => 'CBVH-PP-GF-AP01',
            'started_at' => $now->copy()->subMinutes(45),
            'last_seen_at' => $now->copy()->subMinutes(5),
            'ended_at' => $now->copy()->subMinutes(5),
        ]);

        $this->get('/admin/guest?filter=suspect')
            ->assertOk()
            ->assertSee('11:22:33:44:55:01')
            ->assertSee('Connection Frequency (6 times today)')
            ->assertSee('Usage Duration')
            ->assertSee('11:22:33:44:55:03')
            ->assertSee('Consecutive Days (6 days)')
            ->assertDontSee('11:22:33:44:55:02');

        // ASC / DESC sorting by today_minutes
        $this->get('/admin/guest?sort=today_minutes&dir=asc')
            ->assertOk()
            ->assertSeeInOrder(['11:22:33:44:55:02', '11:22:33:44:55:01']);

        $this->get('/admin/guest?sort=today_minutes&dir=desc')
            ->assertOk()
            ->assertSeeInOrder(['11:22:33:44:55:01', '11:22:33:44:55:02']);

        $csv = $this->get('/admin/guest/export?filter=suspect')->assertOk()->streamedContent();
        $this->assertStringContainsString('11:22:33:44:55:01', $csv);
        $this->assertStringContainsString('Suspected Staff', $csv);
        $this->assertStringNotContainsString('11:22:33:44:55:02', $csv);

        // Mark as trusted vendor -> no longer suspicious
        $this->patch('/admin/guest/11:22:33:44:55:01', [
            'status' => 'trusted',
            'note' => 'Regular VIP Vendor',
        ])->assertRedirect()->assertSessionHas('status');

        $this->get('/admin/guest?filter=suspect')
            ->assertOk()
            ->assertSee('Suspicious (1)')
            ->assertSee('11:22:33:44:55:03');

        Http::fake([
            'https://api.meraki.com/api/v1/networks/N_HQ/clients/provision' => Http::response([], 201),
        ]);

        $this->post('/admin/guest/11:22:33:44:55:01/policy', [
            'network_id' => 'N_HQ',
            'policy' => 'Blocked',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame('blocked', GuestDevice::where('mac', '11:22:33:44:55:01')->value('status'));
    }

    public function test_weekly_report_and_summary_detail_csv_exports_work(): void
    {
        $this->actingAs(User::factory()->create());
        $weekStart = now()->timezone(config('checkin.display_timezone'))->startOfWeek(\Illuminate\Support\Carbon::MONDAY);

        // MAC A: 6 consecutive days (Mon-Sat) + 6 connections on Tuesday (10h total across Mon-Wed)
        for ($d = 0; $d < 6; $d++) {
            $day = $weekStart->copy()->addDays($d)->setTime(9, 0)->utc();
            $count = $d === 1 ? 6 : 1;
            for ($i = 0; $i < $count; $i++) {
                $s = $day->copy()->addMinutes($i * 65);
                GuestSession::create([
                    'mac' => 'aa:aa:aa:aa:aa:01',
                    'network_id' => 'N_HQ',
                    'ssid' => 'CBVH-Guest',
                    'ip' => '172.16.250.21',
                    'ap_name' => 'CBVH-PP-F2-AP01',
                    'manufacturer' => 'Apple',
                    'os' => 'iOS',
                    'started_at' => $s,
                    'last_seen_at' => $s->copy()->addMinutes(60),
                    'ended_at' => $s->copy()->addMinutes(60),
                ]);
            }
        }

        // Extra 4 hours on Monday so Mon-Wed > 9 hours
        $monExtra = $weekStart->copy()->setTime(13, 0)->utc();
        GuestSession::create([
            'mac' => 'aa:aa:aa:aa:aa:01',
            'network_id' => 'N_HQ',
            'ssid' => 'CBVH-Guest',
            'ip' => '172.16.250.21',
            'ap_name' => 'CBVH-PP-F2-AP01',
            'started_at' => $monExtra,
            'last_seen_at' => $monExtra->copy()->addMinutes(240),
            'ended_at' => $monExtra->copy()->addMinutes(240),
        ]);

        $weekStr = $weekStart->toDateString();

        $this->get("/admin/guest/report?week={$weekStr}")
            ->assertOk()
            ->assertSee('aa:aa:aa:aa:aa:01')
            ->assertSee('6 days (Mon–Sat)')
            ->assertSee('Tue (6 times)')
            ->assertSee('Mon–Wed');

        $summaryCsv = $this->get("/admin/guest/report/export?week={$weekStr}")->assertOk()->streamedContent();
        $this->assertStringContainsString('aa:aa:aa:aa:aa:01', $summaryCsv);
        $this->assertStringContainsString('Tue (6 times)', $summaryCsv);

        $detailCsv = $this->get("/admin/guest/report/export-detail?week={$weekStr}")->assertOk()->streamedContent();
        $this->assertStringContainsString('aa:aa:aa:aa:aa:01', $detailCsv);
        $this->assertStringContainsString('CBVH-PP-F2-AP01', $detailCsv);
    }
}
