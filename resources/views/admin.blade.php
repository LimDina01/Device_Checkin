@extends('layouts.app')
@section('title', 'Devices - CBVH Device Check-in')
@section('wrap-class', 'wide')
@section('content')
    <h1>Registered devices</h1>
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
                <td>{{ $d->person?->telegram_username ? '@'.$d->person->telegram_username : '' }}</td>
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
