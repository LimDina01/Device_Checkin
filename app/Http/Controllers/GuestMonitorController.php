<?php

namespace App\Http\Controllers;

use App\Models\GuestDevice;
use App\Models\GuestSession;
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

        $sort = (string) $request->query('sort', 'default');
        if (! in_array($sort, ['default', 'online', 'suspect', 'mac', 'ap', 'today_minutes', 'days_seen', 'last_seen'], true)) {
            $sort = 'default';
        }
        $dir = (string) $request->query('dir', 'desc');
        if (! in_array($dir, ['asc', 'desc'], true)) {
            $dir = 'desc';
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
        });

        if ($sort !== 'default') {
            $filtered = $filtered->sort(function (array $a, array $b) use ($sort, $dir) {
                $va = match ($sort) {
                    'online' => $a['is_online'] ? 1 : 0,
                    'suspect' => $a['is_suspicious'] ? 2 : ($a['status'] === 'blocked' ? 1 : 0),
                    'mac' => $a['mac'],
                    'ap' => strtolower((string) ($a['ap_name'] ?? '')),
                    'today_minutes' => $a['today_minutes'],
                    'days_seen' => [$a['days_seen'], $a['total_minutes_14d']],
                    'last_seen' => $a['last_seen_at']->timestamp,
                };
                $vb = match ($sort) {
                    'online' => $b['is_online'] ? 1 : 0,
                    'suspect' => $b['is_suspicious'] ? 2 : ($b['status'] === 'blocked' ? 1 : 0),
                    'mac' => $b['mac'],
                    'ap' => strtolower((string) ($b['ap_name'] ?? '')),
                    'today_minutes' => $b['today_minutes'],
                    'days_seen' => [$b['days_seen'], $b['total_minutes_14d']],
                    'last_seen' => $b['last_seen_at']->timestamp,
                };

                return $dir === 'asc' ? ($va <=> $vb) : ($vb <=> $va);
            });
        }

        $filtered = $filtered->values();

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
            'sort' => $sort,
            'dir' => $dir,
            'autoSync' => MerakiLookup::autoSyncEnabled(),
            'lastSyncedAt' => MerakiLookup::lastSyncedAt(),
            'consecutiveThreshold' => (int) config('checkin.guest_suspect_consecutive_days', 6),
            'frequencyThreshold' => (int) config('checkin.guest_suspect_daily_connections', 6),
            'duration3dThreshold' => (int) config('checkin.guest_suspect_3d_minutes', 540),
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

    public function export(Request $request, GuestMonitor $monitor)
    {
        $q = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');
        $tz = config('checkin.display_timezone', 'Asia/Phnom_Penh');

        $summaries = $monitor->summarizeAll()->keyBy('mac');
        $allowedMacs = $summaries->filter(function (array $row) use ($q, $filter) {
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
        })->keys()->all();

        $filename = 'guest-time-log-'.now()->timezone($tz)->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($allowedMacs, $summaries, $tz) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'MAC', 'Assessment', 'Suspect Reason', 'Label Status', 'Note',
                'SSID', 'AP', 'IP', 'Manufacturer', 'OS', 'Hostname',
                'Started At', 'Ended / Last Seen', 'Duration (min)', 'Duration', 'State',
            ]);

            if ($allowedMacs !== []) {
                GuestSession::whereIn('mac', $allowedMacs)
                    ->where('last_seen_at', '>=', now()->subDays(14))
                    ->orderBy('mac')
                    ->orderByDesc('started_at')
                    ->chunk(500, function ($rows) use ($out, $summaries, $tz) {
                        foreach ($rows as $s) {
                            $meta = $summaries->get($s->mac);
                            $mins = max(1, (int) $s->started_at->diffInMinutes($s->last_seen_at));
                            $assessment = match (true) {
                                ($meta['status'] ?? '') === 'blocked' => 'Blocked',
                                ($meta['status'] ?? '') === 'trusted' => 'Trusted Guest',
                                (bool) ($meta['is_suspicious'] ?? false) => 'Suspected Staff',
                                default => 'Normal',
                            };

                            fputcsv($out, [
                                $s->mac,
                                $assessment,
                                $meta['suspect_reason'] ?? '',
                                $meta['status'] ?? 'watch',
                                $meta['note'] ?? '',
                                $s->ssid,
                                $s->ap_name,
                                $s->ip,
                                $s->manufacturer,
                                $s->os,
                                $s->description,
                                $s->started_at->copy()->timezone($tz)->format('Y-m-d H:i:s'),
                                $s->last_seen_at->copy()->timezone($tz)->format('Y-m-d H:i:s'),
                                $mins,
                                GuestMonitor::formatDuration($mins),
                                $s->ended_at === null ? 'Online' : 'Offline',
                            ]);
                        }
                    });
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
