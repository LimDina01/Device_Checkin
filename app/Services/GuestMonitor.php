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
        $windowStartUtc = $now->copy()->subDays(14);

        $dailyThreshold = max(30, (int) config('checkin.guest_suspect_daily_minutes', 240));
        $daysThreshold = max(2, (int) config('checkin.guest_suspect_days', 3));

        $sessions = GuestSession::where('last_seen_at', '>=', $windowStartUtc)
            ->orderBy('started_at')
            ->get();

        $notes = GuestDevice::all()->keyBy('mac');

        return $sessions->groupBy('mac')->map(function (Collection $macSessions, string $mac) use (
            $todayStartUtc, $tz, $dailyThreshold, $daysThreshold, $notes
        ) {
            $latest = $macSessions->sortByDesc('last_seen_at')->first();
            $isOnline = $macSessions->contains(fn (GuestSession $s) => $s->ended_at === null);

            $daysSeen = $macSessions
                ->map(fn (GuestSession $s) => $s->started_at->copy()->timezone($tz)->toDateString())
                ->unique()
                ->count();

            $todayTimeline = [];
            $todayMinutes = 0;

            foreach ($macSessions as $s) {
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

            $totalMinutes14d = $macSessions->sum(fn (GuestSession $s) => max(1, (int) $s->started_at->diffInMinutes($s->last_seen_at)));

            /** @var GuestDevice|null $meta */
            $meta = $notes->get($mac);
            $status = $meta?->status ?? 'watch';

            $reasons = [];
            if ($todayMinutes >= $dailyThreshold) {
                $reasons[] = self::formatDuration($todayMinutes).' today';
            }
            if ($daysSeen >= $daysThreshold) {
                $reasons[] = "{$daysSeen} days seen";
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
                'total_minutes_14d' => $totalMinutes14d,
                'total_duration_14d' => self::formatDuration($totalMinutes14d),
                'days_seen' => $daysSeen,
                'today_timeline' => $todayTimeline,
                'status' => $status,
                'note' => $meta?->note,
                'is_suspicious' => $isSuspicious,
                'suspect_reason' => implode(' · ', $reasons),
            ];
        })->sort(function (array $a, array $b) {
            return [$b['is_suspicious'], $b['is_online'], $b['today_minutes'], $b['last_seen_at']->timestamp]
                <=> [$a['is_suspicious'], $a['is_online'], $a['today_minutes'], $a['last_seen_at']->timestamp];
        })->values();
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
