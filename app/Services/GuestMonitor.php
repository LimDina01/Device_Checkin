<?php

namespace App\Services;

use App\Models\GuestDevice;
use App\Models\GuestSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class GuestMonitor
{
    /**
     * Record online/offline sessions for Guest SSIDs from a Meraki client sync batch.
     *
     * @param  array<string, array<string, mixed>>  $rows
     */
    public function recordFromSync(array $rows, Carbon $now): void
    {
        $guestSsids = array_map('strtolower', (array) config('checkin.guest_ssids', ['CBVH-Guest']));
        $guestAps = array_map('strtolower', (array) config('checkin.guest_aps', []));
        if ($guestSsids === []) {
            return;
        }

        $gapMinutes = max(2, (int) config('checkin.guest_session_gap_minutes', 10));
        $cutoff = $now->copy()->subMinutes($gapMinutes);

        $guestRows = [];
        foreach ($rows as $row) {
            $ssid = strtolower((string) ($row['ssid'] ?? ''));
            if ($ssid === '' || ! in_array($ssid, $guestSsids, true)) {
                continue;
            }
            $ap = strtolower(trim((string) ($row['ap_name'] ?? '')));
            if ($guestAps !== [] && ($ap === '' || ! in_array($ap, $guestAps, true))) {
                continue;
            }
            $seenAt = $row['last_seen_at'] instanceof Carbon ? $row['last_seen_at'] : $now;
            if ($seenAt->lt($cutoff)) {
                continue;
            }
            $guestRows[$row['mac']] = [$row, $seenAt];
        }

        if ($guestRows === []) {
            return;
        }

        $openSessions = GuestSession::whereIn('mac', array_keys($guestRows))
            ->whereNull('ended_at')
            ->orderBy('id')
            ->get()
            ->groupBy('mac');

        foreach ($guestRows as $mac => [$row, $seenAt]) {
            /** @var Collection<int, GuestSession> $openGroup */
            $openGroup = $openSessions->get($mac, collect());
            /** @var GuestSession|null $open */
            $open = $openGroup->first();

            // Merge any accidental duplicate open sessions for the same MAC into the first one.
            if ($openGroup->count() > 1) {
                $maxLast = $openGroup->max('last_seen_at');
                $minStart = $openGroup->min('started_at');
                $open->started_at = $minStart;
                $open->last_seen_at = $maxLast;
                GuestSession::whereIn('id', $openGroup->slice(1)->pluck('id'))->delete();
            }

            if ($open) {
                $effectiveLast = $seenAt->gt($open->last_seen_at) ? $seenAt : $open->last_seen_at;
                if ($open->last_seen_at->diffInMinutes($seenAt, false) <= $gapMinutes) {
                    $open->update([
                        'network_id' => $row['network_id'],
                        'ssid' => $row['ssid'],
                        'ip' => $row['ip'],
                        'ap_name' => $row['ap_name'],
                        'manufacturer' => $row['manufacturer'],
                        'os' => $row['os'],
                        'description' => $row['description'],
                        'started_at' => $open->started_at,
                        'last_seen_at' => $effectiveLast,
                    ]);

                    continue;
                }

                $open->update(['ended_at' => $open->last_seen_at]);
            }

            GuestSession::create([
                'mac' => $mac,
                'network_id' => $row['network_id'],
                'ssid' => $row['ssid'],
                'ip' => $row['ip'],
                'ap_name' => $row['ap_name'],
                'manufacturer' => $row['manufacturer'],
                'os' => $row['os'],
                'description' => $row['description'],
                'started_at' => $seenAt,
                'last_seen_at' => $seenAt,
                'ended_at' => null,
            ]);
        }
    }

    /** Mark open sessions as offline once they haven't been seen within the gap window. */
    public function closeStaleSessions(?Carbon $now = null): int
    {
        $now ??= now();
        $gapMinutes = max(2, (int) config('checkin.guest_session_gap_minutes', 10));
        $cutoff = $now->copy()->subMinutes($gapMinutes);

        $stale = GuestSession::whereNull('ended_at')
            ->where('last_seen_at', '<', $cutoff)
            ->get();

        foreach ($stale as $session) {
            $session->update(['ended_at' => $session->last_seen_at]);
        }

        return $stale->count();
    }

    public function pruneOldSessions(int $days = 30): int
    {
        return GuestSession::where('last_seen_at', '<', now()->subDays($days))->delete();
    }

    /**
     * Build per-MAC summary (online status, today's sessions & minutes, multi-day presence, suspicion flag).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function summarizeAll(?Carbon $now = null): Collection
    {
        $now ??= now();
        $tz = config('checkin.display_timezone', 'Asia/Phnom_Penh');
        $todayStartLocal = $now->copy()->timezone($tz)->startOfDay();
        $todayStartUtc = $todayStartLocal->copy()->utc();
        $threeDaysStartUtc = $todayStartLocal->copy()->subDays(2)->utc();
        $windowStartUtc = $now->copy()->subDays(14);

        $consecutiveThreshold = max(2, (int) config('checkin.guest_suspect_consecutive_days', 6));
        $frequencyThreshold = max(2, (int) config('checkin.guest_suspect_daily_connections', 6));
        $duration3dThreshold = max(60, (int) config('checkin.guest_suspect_3d_minutes', 540));

        $guestAps = array_map('strtolower', (array) config('checkin.guest_aps', []));

        $sessions = GuestSession::where('last_seen_at', '>=', $windowStartUtc)
            ->when($guestAps !== [], fn ($q) => $q->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(ap_name)'), $guestAps))
            ->orderBy('started_at')
            ->get();

        $notes = GuestDevice::all()->keyBy('mac');

        return $sessions->groupBy('mac')->map(function (Collection $macSessions, string $mac) use (
            $todayStartUtc, $threeDaysStartUtc, $tz, $consecutiveThreshold, $frequencyThreshold, $duration3dThreshold, $notes
        ) {
            $latest = $macSessions->sortByDesc('last_seen_at')->first();
            $isOnline = $macSessions->contains(fn (GuestSession $s) => $s->ended_at === null);

            $uniqueDates = $macSessions
                ->map(fn (GuestSession $s) => $s->started_at->copy()->timezone($tz)->toDateString())
                ->unique()
                ->sort()
                ->values();
            $daysSeen = $uniqueDates->count();
            $consecutiveDays = self::maxConsecutiveDays($uniqueDates);

            $todayTimeline = [];
            $todayMinutes = 0;
            $minutes3d = 0;

            foreach ($macSessions as $s) {
                if ($s->last_seen_at->gte($threeDaysStartUtc)) {
                    $s3Start = $s->started_at->lt($threeDaysStartUtc) ? $threeDaysStartUtc : $s->started_at;
                    $minutes3d += max(1, (int) $s3Start->diffInMinutes($s->last_seen_at));
                }

                if ($s->last_seen_at->lt($todayStartUtc)) {
                    continue;
                }
                $start = $s->started_at->lt($todayStartUtc) ? $todayStartUtc : $s->started_at;
                $end = $s->last_seen_at;
                $mins = max(1, (int) $start->diffInMinutes($end));
                $todayMinutes += $mins;

                $todayTimeline[] = [
                    'start' => $start->copy()->timezone($tz)->format('H:i'),
                    'end' => $s->ended_at === null ? 'now' : $end->copy()->timezone($tz)->format('H:i'),
                    'minutes' => $mins,
                    'ap' => $s->ap_name,
                    'online' => $s->ended_at === null,
                ];
            }

            $todayConnections = count($todayTimeline);
            $totalMinutes14d = $macSessions->sum(fn (GuestSession $s) => max(1, (int) $s->started_at->diffInMinutes($s->last_seen_at)));

            /** @var GuestDevice|null $meta */
            $meta = $notes->get($mac);
            $status = $meta?->status ?? 'watch';

            $reasons = [];
            if ($consecutiveDays >= $consecutiveThreshold) {
                $reasons[] = "Consecutive Days ({$consecutiveDays} days)";
            }
            if ($todayConnections >= $frequencyThreshold) {
                $reasons[] = "Connection Frequency ({$todayConnections} times today)";
            }
            if ($minutes3d > $duration3dThreshold) {
                $reasons[] = 'Usage Duration ('.self::formatDuration($minutes3d).' in 3 days)';
            }

            $isSuspicious = $status !== 'trusted' && $reasons !== [];

            return [
                'mac' => $mac,
                'network_id' => $latest->network_id,
                'ssid' => $latest->ssid,
                'ip' => $latest->ip,
                'ap_name' => $latest->ap_name,
                'manufacturer' => $latest->manufacturer,
                'os' => $latest->os,
                'description' => $latest->description,
                'is_online' => $isOnline,
                'started_at' => $latest->started_at,
                'last_seen_at' => $latest->last_seen_at,
                'today_minutes' => $todayMinutes,
                'today_duration' => self::formatDuration($todayMinutes),
                'today_connections' => $todayConnections,
                'minutes_3d' => $minutes3d,
                'duration_3d' => self::formatDuration($minutes3d),
                'consecutive_days' => $consecutiveDays,
                'total_minutes_14d' => $totalMinutes14d,
                'total_duration_14d' => self::formatDuration($totalMinutes14d),
                'days_seen' => $daysSeen,
                'today_timeline' => $todayTimeline,
                'status' => $status,
                'note' => $meta?->note,
                'is_suspicious' => $isSuspicious,
                'suspect_reasons' => $reasons,
                'suspect_reason' => implode(' · ', $reasons),
            ];
        })->sort(function (array $a, array $b) {
            return [$b['is_suspicious'], count($b['suspect_reasons']), $b['is_online'], $b['minutes_3d'], $b['last_seen_at']->timestamp]
                <=> [$a['is_suspicious'], count($a['suspect_reasons']), $a['is_online'], $a['minutes_3d'], $a['last_seen_at']->timestamp];
        })->values();
    }

    /** @param  Collection<int, string>  $sortedDates */
    public static function maxConsecutiveDays(Collection $sortedDates): int
    {
        if ($sortedDates->isEmpty()) {
            return 0;
        }

        $max = 1;
        $run = 1;
        $prev = null;

        foreach ($sortedDates as $date) {
            $curr = Carbon::parse($date);
            if ($prev && $prev->copy()->addDay()->isSameDay($curr)) {
                $run++;
                $max = max($max, $run);
            } elseif ($prev && ! $prev->isSameDay($curr)) {
                $run = 1;
            }
            $prev = $curr;
        }

        return $max;
    }

    /**
     * Compile a 7-day (Mon-Sun) Weekly Suspected Staff Report.
     *
     * @return array{start: Carbon, end: Carbon, rows: Collection<int, array<string, mixed>>}
     */
    public function weeklyReport(?Carbon $weekStartLocal = null): array
    {
        $tz = config('checkin.display_timezone', 'Asia/Phnom_Penh');
        $startLocal = ($weekStartLocal ? $weekStartLocal->copy()->timezone($tz) : now()->timezone($tz))
            ->startOfWeek(Carbon::MONDAY)
            ->startOfDay();
        $endLocal = $startLocal->copy()->addDays(6)->endOfDay();

        $startUtc = $startLocal->copy()->utc();
        $endUtc = $endLocal->copy()->utc();

        $consecutiveThreshold = max(2, (int) config('checkin.guest_suspect_consecutive_days', 6));
        $frequencyThreshold = max(2, (int) config('checkin.guest_suspect_daily_connections', 6));
        $duration3dThreshold = max(60, (int) config('checkin.guest_suspect_3d_minutes', 540));
        $guestAps = array_map('strtolower', (array) config('checkin.guest_aps', []));

        $sessions = GuestSession::where('last_seen_at', '>=', $startUtc)
            ->where('started_at', '<=', $endUtc)
            ->when($guestAps !== [], fn ($q) => $q->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(ap_name)'), $guestAps))
            ->orderBy('started_at')
            ->get();

        $notes = GuestDevice::all()->keyBy('mac');

        // Pre-build the 7 local day strings (Mon..Sun)
        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $startLocal->copy()->addDays($i);
            $weekDays[$d->toDateString()] = $d->format('D');
        }
        $dayKeys = array_keys($weekDays);

        $rows = $sessions->groupBy('mac')->map(function (Collection $macSessions, string $mac) use (
            $startUtc, $endUtc, $tz, $weekDays, $dayKeys, $consecutiveThreshold, $frequencyThreshold, $duration3dThreshold, $notes
        ) {
            /** @var GuestDevice|null $meta */
            $meta = $notes->get($mac);
            $status = $meta?->status ?? 'watch';
            if ($status === 'trusted') {
                return null;
            }

            $dailyCounts = array_fill_keys($dayKeys, 0);
            $dailyMinutes = array_fill_keys($dayKeys, 0);
            $apCounts = [];
            $totalMinutes = 0;

            foreach ($macSessions as $s) {
                $clampedStart = $s->started_at->lt($startUtc) ? $startUtc : $s->started_at;
                $clampedEnd = $s->last_seen_at->gt($endUtc) ? $endUtc : $s->last_seen_at;
                $mins = max(1, (int) $clampedStart->diffInMinutes($clampedEnd));
                $dayKey = $clampedStart->copy()->timezone($tz)->toDateString();

                if (isset($dailyCounts[$dayKey])) {
                    $dailyCounts[$dayKey]++;
                    $dailyMinutes[$dayKey] += $mins;
                }
                $totalMinutes += $mins;

                if ($s->ap_name) {
                    $apCounts[$s->ap_name] = ($apCounts[$s->ap_name] ?? 0) + 1;
                }
            }

            // Rule 1: Consecutive days streak within the week
            $activeDates = collect(array_keys(array_filter($dailyCounts, fn ($c) => $c > 0)))->sort()->values();
            [$maxStreak, $streakRange] = self::longestStreakWithRange($activeDates, $weekDays);
            $hitConsecutive = $maxStreak >= $consecutiveThreshold;

            // Rule 2: Connection frequency >= threshold on any day, split by day
            $highFreqDays = [];
            foreach ($dailyCounts as $dayKey => $cnt) {
                if ($cnt >= $frequencyThreshold) {
                    $highFreqDays[] = $weekDays[$dayKey]." ({$cnt} times)";
                }
            }
            $hitFrequency = $highFreqDays !== [];

            // Rule 3: Rolling 3-day windows > 9 hours
            $over3dWindows = [];
            $max3dMinutes = 0;
            for ($i = 0; $i <= 4; $i++) {
                $sum3d = $dailyMinutes[$dayKeys[$i]] + $dailyMinutes[$dayKeys[$i + 1]] + $dailyMinutes[$dayKeys[$i + 2]];
                $max3dMinutes = max($max3dMinutes, $sum3d);
                if ($sum3d > $duration3dThreshold) {
                    $label = $weekDays[$dayKeys[$i]].'–'.$weekDays[$dayKeys[$i + 2]];
                    $over3dWindows[] = self::formatDuration($sum3d)." ({$label})";
                }
            }
            $hitDuration = $over3dWindows !== [];

            if (! $hitConsecutive && ! $hitFrequency && ! $hitDuration) {
                return null;
            }

            arsort($apCounts);
            $latest = $macSessions->sortByDesc('last_seen_at')->first();

            $categories = [];
            if ($hitConsecutive) {
                $categories[] = 'Consecutive Days';
            }
            if ($hitFrequency) {
                $categories[] = 'Connection Frequency';
            }
            if ($hitDuration) {
                $categories[] = 'Usage Duration';
            }

            return [
                'mac' => $mac,
                'network_id' => $latest->network_id,
                'ssid' => $latest->ssid,
                'ip' => $latest->ip,
                'main_ap' => array_key_first($apCounts) ?? $latest->ap_name,
                'manufacturer' => $latest->manufacturer,
                'os' => $latest->os,
                'description' => $latest->description,
                'status' => $status,
                'note' => $meta?->note,
                'categories' => $categories,
                'hit_consecutive' => $hitConsecutive,
                'consecutive_days' => $maxStreak,
                'consecutive_label' => $hitConsecutive ? "{$maxStreak} days ({$streakRange})" : '—',
                'hit_frequency' => $hitFrequency,
                'high_freq_days' => $highFreqDays,
                'high_freq_label' => $highFreqDays !== [] ? implode(', ', $highFreqDays) : '—',
                'hit_duration' => $hitDuration,
                'over_3d_windows' => $over3dWindows,
                'over_3d_label' => $over3dWindows !== [] ? implode(', ', $over3dWindows) : '—',
                'max_3d_minutes' => $max3dMinutes,
                'days_seen' => $activeDates->count(),
                'total_sessions' => $macSessions->count(),
                'total_minutes' => $totalMinutes,
                'total_duration' => self::formatDuration($totalMinutes),
                'sessions' => $macSessions,
            ];
        })->filter()->sort(function (array $a, array $b) {
            return [count($b['categories']), $b['total_minutes']] <=> [count($a['categories']), $a['total_minutes']];
        })->values();

        return [
            'start' => $startLocal,
            'end' => $endLocal,
            'rows' => $rows,
        ];
    }

    /**
     * @param  Collection<int, string>  $sortedDates
     * @param  array<string, string>  $dayLabels
     * @return array{0: int, 1: string}
     */
    private static function longestStreakWithRange(Collection $sortedDates, array $dayLabels): array
    {
        if ($sortedDates->isEmpty()) {
            return [0, ''];
        }

        $bestLen = 1;
        $bestStart = $sortedDates[0];
        $bestEnd = $sortedDates[0];

        $runLen = 1;
        $runStart = $sortedDates[0];
        $prev = Carbon::parse($sortedDates[0]);

        for ($i = 1; $i < $sortedDates->count(); $i++) {
            $currStr = $sortedDates[$i];
            $curr = Carbon::parse($currStr);
            if ($prev->copy()->addDay()->isSameDay($curr)) {
                $runLen++;
            } else {
                $runLen = 1;
                $runStart = $currStr;
            }

            if ($runLen > $bestLen) {
                $bestLen = $runLen;
                $bestStart = $runStart;
                $bestEnd = $currStr;
            }
            $prev = $curr;
        }

        $range = ($dayLabels[$bestStart] ?? $bestStart).'–'.($dayLabels[$bestEnd] ?? $bestEnd);

        return [$bestLen, $range];
    }

    public static function formatDuration(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes.'m';
        }
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $m > 0 ? "{$h}h {$m}m" : "{$h}h";
    }
}
