@extends('layouts.app')
@section('title', 'Devices - CBVH Device Check-in')
@section('wrap-class', 'wide')
@section('content')
    <h1>Registered devices</h1>

    @if (session('status'))
        <div class="card" style="padding:10px 14px;margin:10px 0"><span class="ok">{{ session('status') }}</span></div>
    @endif
    @if (session('error'))
        <div class="card" style="padding:10px 14px;margin:10px 0"><span class="err">{{ session('error') }}</span></div>
    @endif

    <div class="card" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;padding:12px 14px;margin:12px 0">
        <div>
            <strong>Meraki sync:</strong>
            @if ($autoSync)
                <span class="ok">Auto</span> <span class="hint">(every 1 min)</span>
            @else
                <span class="warn">Manual</span> <span class="hint">(auto-sync paused)</span>
            @endif
            <span class="hint">
                · {{ number_format($cachedClientsCount) }} cached
                @if ($lastSyncedAt)
                    · last synced {{ $lastSyncedAt->timezone(config('checkin.display_timezone'))->format('Y-m-d H:i:s') }}
                @endif
            </span>
        </div>
        <div style="display:flex;gap:8px;align-items:center">
            <form method="POST" action="{{ route('admin.sync-mode') }}" style="margin:0">
                @csrf
                <input type="hidden" name="mode" value="{{ $autoSync ? 'manual' : 'auto' }}">
                <button type="submit" class="secondary" style="width:auto;margin:0;padding:8px 14px;font-size:.9rem">
                    Switch to {{ $autoSync ? 'Manual' : 'Auto' }}
                </button>
            </form>
            <form method="POST" action="{{ route('admin.sync-now') }}" style="margin:0">
                @csrf
                <button type="submit" style="width:auto;margin:0;padding:8px 14px;font-size:.9rem">Sync now</button>
            </form>
        </div>
    </div>

    <form method="GET" style="display:flex;gap:8px;align-items:center;margin:12px 0">
        <input name="q" value="{{ $q }}" placeholder="Search name, @username, department, MAC or IP" style="flex:1">
        <button type="submit" style="width:auto;margin:0;padding:12px 18px">Search</button>
        <a class="btn" href="{{ route('admin.export') }}" style="width:auto;margin:0;padding:12px 18px">Export CSV</a>
    </form>
    <p class="hint">{{ $devices->total() }} device(s). "MAC pending" means the Wi-Fi system hasn't reported this IP yet.</p>
    <div style="overflow-x:auto">
    <table>
        <thead>
            <tr>
                <th>Name</th><th>Department</th><th>Telegram</th><th>Device</th><th>MAC</th><th>Last IP</th>
                <th>Wi-Fi / AP</th><th>Named in Meraki</th><th>Last seen</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($devices as $d)
            <tr>
                <td>{{ $d->person?->real_name }}</td>
                <td>{{ $d->person?->department }}</td>
                <td>
                    {{ $d->person?->telegram_username ? '@'.$d->person->telegram_username : '' }}
                    @php $tgName = trim(($d->person?->telegram_first_name ?? '').' '.($d->person?->telegram_last_name ?? '')); @endphp
                    @if ($tgName !== '')
                        <br><span class="hint">{{ $tgName }}</span>
                    @endif
                </td>
                <td>{{ $d->label ?? '-' }}<br><span class="hint">{{ $d->manufacturer }} {{ $d->os }}</span></td>
                <td class="mono">{!! $d->mac ? e($d->mac) : '<span class="warn">pending</span>' !!}</td>
                <td class="mono">{{ $d->last_ip }}</td>
                <td>{{ $d->ssid }}<br><span class="hint">{{ $d->ap_name }}</span></td>
                <td>{!! $d->named_in_controller_at ? '<span class="ok">yes</span>' : '<span class="hint">'.e($d->naming_note ?? '-').'</span>' !!}</td>
                <td>{{ $d->last_seen_at?->timezone(config('checkin.display_timezone'))->format('Y-m-d H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="hint">No devices yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    {{ $devices->links('pagination::simple-tailwind') }}
@endsection
