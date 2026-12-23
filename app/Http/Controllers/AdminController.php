<?php

namespace App\Http\Controllers;

use App\Jobs\NameDeviceInMeraki;
use App\Models\Checkin;
use App\Models\Device;
use App\Models\MerakiClient;
use App\Models\PairingCode;
use App\Models\Person;
use App\Services\GuestMonitor;
use App\Services\MacLookup\MerakiLookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/** Device list. Open to anyone on the office network for now (agreed 2026-12-18). */
class AdminController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        if (! in_array($status, ['all', 'named', 'pending', 'attention'], true)) {
            $status = 'all';
        }

        $perPage = (int) $request->query('per_page', 25);
        if (! in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $devices = Device::with('person')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(fn ($w) => $w
                    ->where('mac', 'like', $like)
                    ->orWhere('last_ip', 'like', $like)
                    ->orWhere('label', 'like', $like)
                    ->orWhere('ssid', 'like', $like)
                    ->orWhere('ap_name', 'like', $like)
                    ->orWhereHas('person', fn ($p) => $p
                        ->where('real_name', 'like', $like)
                        ->orWhere('telegram_username', 'like', $like)
                        ->orWhere('telegram_first_name', 'like', $like)
                        ->orWhere('telegram_last_name', 'like', $like)
                        ->orWhere('department', 'like', $like)));
            })
            ->when($status === 'named', fn ($query) => $query->whereNotNull('named_in_controller_at'))
            ->when($status === 'pending', fn ($query) => $query->whereNull('mac'))
            ->when($status === 'attention', fn ($query) => $query->whereNotNull('mac')->whereNull('named_in_controller_at'))
            ->orderByDesc('last_seen_at')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin', [
            'devices' => $devices,
            'q' => $q,
            'status' => $status,
            'perPage' => $perPage,
            'stats' => [
                'totalDevices' => Device::count(),
                'totalPeople' => Person::count(),
                'namedInMeraki' => Device::whereNotNull('named_in_controller_at')->count(),
                'pendingMacs' => Device::whereNull('mac')->count(),
                'attentionCount' => Device::whereNotNull('mac')->whereNull('named_in_controller_at')->count(),
            ],
            'autoSync' => MerakiLookup::autoSyncEnabled(),
            'cachedClientsCount' => MerakiClient::count(),
            'lastSyncedAt' => MerakiLookup::lastSyncedAt(),
            'suspectCount' => app(GuestMonitor::class)->summarizeAll()->where('is_suspicious', true)->count(),
        ]);
    }

    public function updateDevice(Request $request, Device $device)
    {
        $data = $request->validate([
            'real_name' => ['required', 'string', 'min:2', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'telegram_username' => ['nullable', 'string', 'max:100'],
            'label' => ['nullable', 'string', 'max:100'],
            'resync_meraki' => ['nullable', 'boolean'],
        ]);

        $person = $device->person;
        if ($person) {
            $username = ltrim(trim((string) ($data['telegram_username'] ?? '')), '@');
            $person->update([
                'real_name' => trim($data['real_name']),
                'department' => isset($data['department']) && trim($data['department']) !== '' ? trim($data['department']) : null,
                'telegram_username' => $username !== '' ? $username : null,
            ]);
        }

        $device->label = isset($data['label']) && trim($data['label']) !== '' ? trim($data['label']) : null;

        $queued = false;
        if ($request->boolean('resync_meraki') && $device->mac && $device->lookup_source) {
            $device->naming_note = 'queued';
            $device->named_in_controller_at = null;
            $queued = true;
        }
        $device->save();

        if ($queued) {
            NameDeviceInMeraki::dispatch($device->id);
        }

        $msg = 'Updated '.($person?->real_name ?? 'device').'.';
        if ($queued) {
            $msg .= ' Re-syncing name to Meraki.';
        }

        return back()->with('status', $msg);
    }

    public function destroyDevice(Device $device)
    {
        $name = $device->person?->real_name ?? 'Device';
        $mac = $device->mac ?? $device->last_ip;
        $device->delete();

        return back()->with('status', "Removed device {$mac} ({$name}).");
    }

    public function resetPerson(Person $person)
    {
        $name = $person->real_name;
        $count = $person->devices()->count();
        $person->delete();

        return back()->with('status', "Reset {$name} ({$count} device(s) removed). They will see the first-time registration screen next time they open the bot.");
    }

    public function clearAll()
    {
        $devices = Device::count();
        $people = Person::count();

        DB::transaction(function () {
            Checkin::query()->delete();
            PairingCode::query()->delete();
            Device::query()->delete();
            Person::query()->delete();
        });

        return redirect()->route('admin')->with('status', "Cleared all registrations ({$people} people, {$devices} devices).");
    }

    public function setSyncMode(Request $request)
    {
        $data = $request->validate(['mode' => ['required', 'in:auto,manual']]);
        $auto = $data['mode'] === 'auto';
        MerakiLookup::setAutoSync($auto);

        return redirect()->route('admin')->with(
            'status',
            $auto ? 'Meraki sync switched to Auto (every 1 minute).' : 'Meraki sync switched to Manual.'
        );
    }

    public function syncNow()
    {
        $exitCode = Artisan::call('meraki:sync-clients');
        $output = trim(Artisan::output());

        if ($exitCode !== 0) {
            return redirect()->route('admin')->with('error', 'Meraki sync finished with errors: '.$output);
        }

        return redirect()->route('admin')->with('status', 'Meraki sync complete. '.($output ?: ''));
    }

    public function export(Request $request)
    {
        $filename = 'devices-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads Khmer/UTF-8 correctly
            fputcsv($out, ['Name', 'Department', 'Telegram', 'Telegram Name', 'Device', 'MAC', 'Last IP', 'SSID', 'AP', 'Source', 'Named in Meraki', 'First seen', 'Last seen']);
            Device::with('person')->orderByDesc('last_seen_at')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $d) {
                    $tgName = trim(($d->person?->telegram_first_name ?? '').' '.($d->person?->telegram_last_name ?? ''));
                    fputcsv($out, [
                        $d->person?->real_name, $d->person?->department,
                        $d->person?->telegram_username ? '@'.$d->person->telegram_username : '',
                        $tgName,
                        $d->label, $d->mac ?? 'pending', $d->last_ip, $d->ssid, $d->ap_name, $d->lookup_source,
                        $d->named_in_controller_at ? 'yes' : ($d->naming_note ?? ''),
                        $d->first_seen_at, $d->last_seen_at,
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
