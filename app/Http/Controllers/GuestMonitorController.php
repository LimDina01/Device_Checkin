<?php

namespace App\Http\Controllers;

use App\Models\GuestDevice;
use App\Services\GuestMonitor;
use App\Services\MacLookup\MerakiLookup;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class GuestMonitorController extends Controller
{
    public function index(Request $request, GuestMonitor $monitor)
    {
        $q = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');
        if (! in_array($filter, ['all', 'suspect', 'online', 'trusted', 'blocked'], true)) {
            $filter = 'all';
        }

        $perPage = (int) $request->query('per_page', 25);
        if (! in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $all = $monitor->summarizeAll();

        $counts = [
            'all' => $all->count(),
            'suspect' => $all->where('is_suspicious', true)->count(),
            'online' => $all->where('is_online', true)->count(),
            'trusted' => $all->where('status', 'trusted')->count(),
            'blocked' => $all->where('status', 'blocked')->count(),
            'todayDevices' => $all->where('today_minutes', '>', 0)->count(),
        ];

        $filtered = $all->filter(function (array $row) use ($q, $filter) {
            if ($filter === 'suspect' && ! $row['is_suspicious']) {
                return false;
            }
            if ($filter === 'online' && ! $row['is_online']) {
                return false;
            }
            if ($filter === 'trusted' && $row['status'] !== 'trusted') {
                return false;
            }
            if ($filter === 'blocked' && $row['status'] !== 'blocked') {
                return false;
            }
            if ($q !== '') {
                $needle = mb_strtolower($q);
                $hay = mb_strtolower(implode(' ', array_filter([
                    $row['mac'], $row['ip'], $row['ap_name'], $row['ssid'],
                    $row['manufacturer'], $row['os'], $row['description'], $row['note'],
                ])));

                return str_contains($hay, $needle);
            }

            return true;
        })->values();

        $page = max(1, (int) $request->query('page', 1));
        $items = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('admin-guest', [
            'guests' => $items,
            'counts' => $counts,
            'q' => $q,
            'filter' => $filter,
            'perPage' => $perPage,
            'autoSync' => MerakiLookup::autoSyncEnabled(),
            'lastSyncedAt' => MerakiLookup::lastSyncedAt(),
            'dailyThreshold' => (int) config('checkin.guest_suspect_daily_minutes', 180),
            'daysThreshold' => (int) config('checkin.guest_suspect_days', 3),
        ]);
    }

    public function update(Request $request, string $mac)
    {
        $mac = strtolower(trim($mac));
        $data = $request->validate([
            'status' => ['required', 'in:watch,trusted,blocked'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        GuestDevice::updateOrCreate(
            ['mac' => $mac],
            [
                'status' => $data['status'],
                'note' => isset($data['note']) && trim($data['note']) !== '' ? trim($data['note']) : null,
            ],
        );

        return back()->with('status', "Updated Guest device {$mac} ({$data['status']}).");
    }

    public function setPolicy(Request $request, string $mac)
    {
        $mac = strtolower(trim($mac));
        $data = $request->validate([
            'network_id' => ['required', 'string', 'max:60'],
            'policy' => ['required', 'in:Blocked,Normal'],
        ]);

        $meraki = new MerakiLookup((array) config('checkin.meraki'));
        $result = $meraki->setClientPolicy($data['network_id'], $mac, $data['policy']);

        if ($result !== 'ok') {
            return back()->with('error', "Meraki policy update for {$mac} failed: {$result}");
        }

        GuestDevice::updateOrCreate(
            ['mac' => $mac],
            ['status' => $data['policy'] === 'Blocked' ? 'blocked' : 'watch'],
        );

        return back()->with('status', "Set Meraki policy for {$mac} to {$data['policy']}.");
    }
}
