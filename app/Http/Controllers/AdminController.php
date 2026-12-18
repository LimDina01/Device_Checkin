<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\MerakiClient;
use App\Services\MacLookup\MerakiLookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/** Device list. Open to anyone on the office network for now (agreed 2026-12-18). */
class AdminController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $devices = Device::with('person')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(fn ($w) => $w
                    ->where('mac', 'like', $like)
                    ->orWhere('last_ip', 'like', $like)
                    ->orWhere('label', 'like', $like)
                    ->orWhereHas('person', fn ($p) => $p
                        ->where('real_name', 'like', $like)
                        ->orWhere('telegram_username', 'like', $like)
                        ->orWhere('department', 'like', $like)));
            })
            ->orderByDesc('last_seen_at')
            ->paginate(50)
            ->withQueryString();

        return view('admin', [
            'devices' => $devices,
            'q' => $q,
            'autoSync' => MerakiLookup::autoSyncEnabled(),
            'cachedClientsCount' => MerakiClient::count(),
            'lastSyncedAt' => MerakiLookup::lastSyncedAt(),
        ]);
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
