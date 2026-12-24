<?php

namespace App\Http\Controllers;

use App\Models\GuestDevice;
use App\Models\GuestSession;
use App\Services\GuestMonitor;
use App\Services\MacLookup\MerakiLookup;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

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

    public function weeklyReport(Request $request, GuestMonitor $monitor)
    {
        $tz = config('checkin.display_timezone', 'Asia/Phnom_Penh');
        $weekParam = trim((string) $request->query('week', ''));
        $weekStart = $weekParam !== ''
            ? Carbon::parse($weekParam, $tz)->startOfWeek(Carbon::MONDAY)
            : now()->timezone($tz)->startOfWeek(Carbon::MONDAY);

        $report = $monitor->weeklyReport($weekStart);
        $q = trim((string) $request->query('q', ''));
        $rows = $report['rows'];

        if ($q !== '') {
            $needle = mb_strtolower($q);
            $rows = $rows->filter(function (array $r) use ($needle) {
                $hay = mb_strtolower(implode(' ', array_filter([
                    $r['mac'], $r['ip'], $r['main_ap'], $r['manufacturer'], $r['os'], $r['description'], $r['note'],
                    implode(' ', $r['categories']), $r['high_freq_label'], $r['over_3d_label'],
                ])));

                return str_contains($hay, $needle);
            })->values();
        }

        $perPage = (int) $request->query('per_page', 25);
        if (! in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }
        $page = max(1, (int) $request->query('page', 1));
        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('admin-guest-report', [
            'rows' => $paginator,
            'allCount' => $report['rows']->count(),
            'counts' => [
                'consecutive' => $report['rows']->where('hit_consecutive', true)->count(),
                'frequency' => $report['rows']->where('hit_frequency', true)->count(),
                'duration' => $report['rows']->where('hit_duration', true)->count(),
            ],
            'weekStart' => $report['start'],
            'weekEnd' => $report['end'],
            'prevWeek' => $report['start']->copy()->subWeek()->toDateString(),
            'nextWeek' => $report['start']->copy()->addWeek()->toDateString(),
            'thisWeek' => now()->timezone($tz)->startOfWeek(Carbon::MONDAY)->toDateString(),
            'lastWeek' => now()->timezone($tz)->startOfWeek(Carbon::MONDAY)->subWeek()->toDateString(),
            'q' => $q,
            'perPage' => $perPage,
            'suspectCount' => $monitor->summarizeAll()->where('is_suspicious', true)->count(),
        ]);
    }

    public function exportWeeklySummary(Request $request, GuestMonitor $monitor)
    {
        $tz = config('checkin.display_timezone', 'Asia/Phnom_Penh');
        $weekParam = trim((string) $request->query('week', ''));
        $weekStart = $weekParam !== ''
            ? Carbon::parse($weekParam, $tz)->startOfWeek(Carbon::MONDAY)
            : now()->timezone($tz)->startOfWeek(Carbon::MONDAY);

        $report = $monitor->weeklyReport($weekStart);
        $filename = 'weekly-suspect-summary-'.$report['start']->format('Ymd').'-to-'.$report['end']->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Week', 'MAC', 'Device', 'Hostname', 'Main AP', 'Last IP',
                'Matched Categories', 'Consecutive Days (6+)', 'High-Frequency Days (6+ times/day)', '3-Day Usage (>9h)',
                'Days Seen', 'Total Sessions', 'Total Week Time', 'Status', 'Note',
            ]);
            $weekLabel = $report['start']->format('Y-m-d').' to '.$report['end']->format('Y-m-d');
            foreach ($report['rows'] as $r) {
                fputcsv($out, [
                    $weekLabel,
                    $r['mac'],
                    trim(($r['manufacturer'] ?? '').' '.($r['os'] ?? '')),
                    $r['description'] ?? '',
                    $r['main_ap'] ?? '',
                    $r['ip'] ?? '',
                    implode(', ', $r['categories']),
                    $r['consecutive_label'],
                    $r['high_freq_label'],
                    $r['over_3d_label'],
                    $r['days_seen'],
                    $r['total_sessions'],
                    $r['total_duration'],
                    $r['status'],
                    $r['note'] ?? '',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportWeeklyDetail(Request $request, GuestMonitor $monitor)
    {
        $tz = config('checkin.display_timezone', 'Asia/Phnom_Penh');
        $weekParam = trim((string) $request->query('week', ''));
        $weekStart = $weekParam !== ''
            ? Carbon::parse($weekParam, $tz)->startOfWeek(Carbon::MONDAY)
            : now()->timezone($tz)->startOfWeek(Carbon::MONDAY);

        $report = $monitor->weeklyReport($weekStart);
        $filename = 'weekly-suspect-detail-'.$report['start']->format('Ymd').'-to-'.$report['end']->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($report, $tz) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'MAC', 'Matched Categories', 'Day', 'Started At', 'Ended / Last Seen',
                'Duration (min)', 'Duration', 'State', 'SSID', 'AP', 'IP', 'Device', 'Hostname', 'Note',
            ]);

            foreach ($report['rows'] as $r) {
                $cats = implode(', ', $r['categories']);
                $device = trim(($r['manufacturer'] ?? '').' '.($r['os'] ?? ''));
                foreach ($r['sessions']->sortByDesc('started_at') as $s) {
                    $mins = max(1, (int) $s->started_at->diffInMinutes($s->last_seen_at));
                    $localStart = $s->started_at->copy()->timezone($tz);
                    fputcsv($out, [
                        $r['mac'],
                        $cats,
                        $localStart->format('D Y-m-d'),
                        $localStart->format('Y-m-d H:i:s'),
                        $s->last_seen_at->copy()->timezone($tz)->format('Y-m-d H:i:s'),
                        $mins,
                        GuestMonitor::formatDuration($mins),
                        $s->ended_at === null ? 'Online' : 'Offline',
                        $s->ssid,
                        $s->ap_name,
                        $s->ip,
                        $device,
                        $s->description,
                        $r['note'] ?? '',
                    ]);
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
