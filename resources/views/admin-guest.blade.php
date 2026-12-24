@extends('layouts.app')
@section('title', 'Guest Wi-Fi Monitor — CBVH Device Check-in')
@section('wrap-class', 'admin-shell')

@push('head')
<style>
    :root {
        --adm-bg: #f1f5f9;
        --adm-surface: #ffffff;
        --adm-border: #e2e8f0;
        --adm-text: #0f172a;
        --adm-muted: #64748b;
        --adm-accent: #2563eb;
        --adm-accent-hover: #1d4ed8;
        --adm-accent-soft: #eff6ff;
        --adm-ok-bg: #ecfdf5; --adm-ok-fg: #047857; --adm-ok-bd: #a7f3d0;
        --adm-warn-bg: #fffbeb; --adm-warn-fg: #b45309; --adm-warn-bd: #fde68a;
        --adm-err-bg: #fef2f2; --adm-err-fg: #b91c1c; --adm-err-bd: #fecaca;
        --adm-info-bg: #eff6ff; --adm-info-fg: #1d4ed8; --adm-info-bd: #bfdbfe;
        --adm-slate-bg: #f1f5f9; --adm-slate-fg: #475569; --adm-slate-bd: #cbd5e1;
        --adm-shadow: 0 1px 2px rgba(15,23,42,.05), 0 4px 12px rgba(15,23,42,.04);
        --adm-radius: 14px;
    }

    body { background: var(--adm-bg); color: var(--adm-text); -webkit-font-smoothing: antialiased; }
    .wrap.admin-shell { max-width: 1380px; padding: 24px 24px 64px; }
    .admin-shell button, .admin-shell .btn, .admin-shell input, .admin-shell select { width: auto; margin: 0; font-family: inherit; }

    .adm-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 22px; }
    .adm-brand { display: flex; align-items: center; gap: 14px; }
    .adm-logo { width: 56px; height: 56px; border-radius: 12px; background: #fff; border: 1px solid var(--adm-border); padding: 4px; display: grid; place-items: center; box-shadow: var(--adm-shadow); flex-shrink: 0; }
    .adm-logo img { width: 100%; height: 100%; object-fit: contain; }
    .adm-title { font-size: 1.45rem; font-weight: 700; letter-spacing: -.02em; margin: 0; line-height: 1.2; }
    .adm-subtitle { font-size: .88rem; color: var(--adm-muted); margin: 2px 0 0; }
    .adm-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }

    .adm-nav { display: flex; gap: 6px; margin-bottom: 18px; border-bottom: 1px solid var(--adm-border); padding-bottom: 10px; }
    .adm-nav-tab { padding: 8px 14px; border-radius: 10px; font-size: .875rem; font-weight: 600; text-decoration: none; color: var(--adm-muted); border: 1px solid transparent; }
    .adm-nav-tab:hover { background: #e2e8f0; color: var(--adm-text); }
    .adm-nav-tab.active { background: var(--adm-surface); color: var(--adm-accent); border-color: var(--adm-border); box-shadow: 0 1px 2px rgba(15,23,42,.05); }

    .a-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 9px 15px; border-radius: 10px; font-size: .875rem; font-weight: 600; border: 1px solid transparent; cursor: pointer; text-decoration: none; transition: all .15s ease; line-height: 1.2; white-space: nowrap; }
    .a-btn-primary { background: var(--adm-accent); color: #fff; }
    .a-btn-primary:hover { background: var(--adm-accent-hover); }
    .a-btn-ghost { background: var(--adm-surface); color: var(--adm-text); border-color: var(--adm-border); }
    .a-btn-ghost:hover { background: #f8fafc; border-color: #cbd5e1; }
    .a-btn-danger { background: var(--adm-err-bg); color: var(--adm-err-fg); border-color: var(--adm-err-bd); }
    .a-btn-danger:hover { background: #fee2e2; }
    .a-btn-sm { padding: 6px 11px; font-size: .8rem; border-radius: 8px; }

    .adm-alert { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-radius: 12px; margin-bottom: 18px; font-size: .9rem; font-weight: 500; border: 1px solid; }
    .adm-alert-ok { background: var(--adm-ok-bg); color: var(--adm-ok-fg); border-color: var(--adm-ok-bd); }
    .adm-alert-err { background: var(--adm-err-bg); color: var(--adm-err-fg); border-color: var(--adm-err-bd); }

    .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
    @media (max-width: 1024px) { .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 560px) { .kpi-grid { grid-template-columns: 1fr; } }
    .kpi-card { background: var(--adm-surface); border: 1px solid var(--adm-border); border-radius: var(--adm-radius); padding: 16px 18px; box-shadow: var(--adm-shadow); display: flex; flex-direction: column; gap: 8px; }
    .kpi-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .kpi-label { font-size: .78rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--adm-muted); }
    .kpi-value { font-size: 1.75rem; font-weight: 700; letter-spacing: -.03em; line-height: 1.1; }
    .kpi-sub { font-size: .82rem; color: var(--adm-muted); }

    .pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px; font-size: .75rem; font-weight: 600; border: 1px solid transparent; line-height: 1.3; white-space: nowrap; }
    .pill-dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .pill-ok { background: var(--adm-ok-bg); color: var(--adm-ok-fg); border-color: var(--adm-ok-bd); }
    .pill-warn { background: var(--adm-warn-bg); color: var(--adm-warn-fg); border-color: var(--adm-warn-bd); }
    .pill-err { background: var(--adm-err-bg); color: var(--adm-err-fg); border-color: var(--adm-err-bd); }
    .pill-info { background: var(--adm-info-bg); color: var(--adm-info-fg); border-color: var(--adm-info-bd); }
    .pill-slate { background: var(--adm-slate-bg); color: var(--adm-slate-fg); border-color: var(--adm-slate-bd); }

    .panel { background: var(--adm-surface); border: 1px solid var(--adm-border); border-radius: var(--adm-radius); box-shadow: var(--adm-shadow); overflow: hidden; }
    .toolbar { padding: 14px 18px; border-bottom: 1px solid var(--adm-border); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; background: #fafcff; }
    .search-box { display: flex; align-items: center; gap: 8px; flex: 1; min-width: 260px; max-width: 440px; position: relative; }
    .search-box svg { position: absolute; left: 12px; color: var(--adm-muted); pointer-events: none; }
    .search-input { width: 100% !important; padding: 9px 12px 9px 36px; border: 1px solid var(--adm-border); border-radius: 10px; font-size: .88rem; background: #fff; color: var(--adm-text); }
    .filter-group { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .filter-tab { padding: 7px 12px; border-radius: 9px; font-size: .82rem; font-weight: 600; color: var(--adm-muted); text-decoration: none; border: 1px solid transparent; }
    .filter-tab:hover { background: #e2e8f0; color: var(--adm-text); }
    .filter-tab.active { background: var(--adm-accent-soft); color: var(--adm-accent); border-color: var(--adm-info-bd); }
    .per-page-select { padding: 7px 10px; border: 1px solid var(--adm-border); border-radius: 9px; font-size: .82rem; font-weight: 500; background: #fff; color: var(--adm-text); }

    .table-wrap { overflow-x: auto; }
    table.adm-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
    table.adm-table thead th { background: #f8fafc; color: var(--adm-muted); font-size: .74rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; padding: 11px 14px; border-bottom: 1px solid var(--adm-border); white-space: nowrap; }
    .th-sort { color: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
    .th-sort:hover { color: var(--adm-text); }
    .th-sort.active { color: var(--adm-accent); }
    table.adm-table tbody td { padding: 13px 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    table.adm-table tbody tr:hover { background: #f8fafc; }
    .sub-line { font-size: .78rem; color: var(--adm-muted); margin-top: 2px; line-height: 1.3; }
    .mac-chip { display: inline-flex; padding: 4px 8px; border-radius: 7px; background: #f1f5f9; border: 1px solid #e2e8f0; font-family: ui-monospace, Consolas, monospace; font-size: .8rem; color: #0f172a; }
    .sess-chip { display: inline-block; padding: 2px 7px; margin: 2px 3px 2px 0; border-radius: 6px; background: #f1f5f9; border: 1px solid #e2e8f0; font-size: .75rem; font-family: ui-monospace, Consolas, monospace; }
    .sess-chip.live { background: var(--adm-ok-bg); border-color: var(--adm-ok-bd); color: var(--adm-ok-fg); }
    .sess-more-btn { background: transparent; border: 1px dashed #cbd5e1; color: var(--adm-accent); border-radius: 6px; padding: 2px 7px; font-size: .73rem; font-weight: 600; cursor: pointer; margin: 2px 0; }
    .sess-more-btn:hover { background: var(--adm-accent-soft); border-color: var(--adm-accent); }
    .sess-extra { display: none; }
    .sess-extra.open { display: inline; }

    .pager { padding: 14px 18px; border-top: 1px solid var(--adm-border); background: #fafcff; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; font-size: .84rem; color: var(--adm-muted); }
    .pager-links { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
    .page-btn { min-width: 34px; height: 34px; padding: 0 10px; border-radius: 8px; border: 1px solid var(--adm-border); background: #fff; color: var(--adm-text); font-size: .83rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
    .page-btn.active { background: var(--adm-accent); color: #fff; border-color: var(--adm-accent); }
    .page-btn.disabled { opacity: .45; pointer-events: none; }

    .modal-backdrop { position: fixed; inset: 0; background: rgba(15,23,42,.52); backdrop-filter: blur(3px); display: none; align-items: center; justify-content: center; padding: 16px; z-index: 50; }
    .modal-backdrop.open { display: flex; }
    .modal-card { width: 100%; max-width: 440px; background: #fff; border-radius: 16px; box-shadow: 0 20px 50px rgba(15,23,42,.25); border: 1px solid var(--adm-border); overflow: hidden; }
    .modal-head { padding: 16px 20px; border-bottom: 1px solid var(--adm-border); display: flex; align-items: center; justify-content: space-between; }
    .modal-head h2 { margin: 0; font-size: 1.05rem; font-weight: 700; }
    .modal-body { padding: 18px 20px; }
    .field { margin-bottom: 14px; }
    .field label { display: block; font-size: .82rem; font-weight: 600; margin: 0 0 5px; }
    .field input, .field select { width: 100% !important; padding: 10px 12px; border: 1px solid var(--adm-border); border-radius: 10px; font-size: .92rem; background: #fff; color: var(--adm-text); }
    .modal-foot { padding: 14px 20px; border-top: 1px solid var(--adm-border); background: #fafcff; display: flex; justify-content: flex-end; gap: 8px; }

    @media (max-width: 860px) {
        .wrap.admin-shell { padding: 14px 12px 48px; }
        .adm-header { gap: 12px; margin-bottom: 14px; }
        .adm-actions { width: 100%; }
        .adm-nav { overflow-x: auto; flex-wrap: nowrap; }
        .adm-nav-tab { white-space: nowrap; }
        .toolbar { padding: 12px; gap: 10px; }
        .search-box { min-width: 0; max-width: none; width: 100%; flex-wrap: wrap; }
        .search-input { flex: 1; min-width: 180px; }
        .filter-group { width: 100%; }
        .pager { flex-direction: column; align-items: stretch; gap: 10px; }
        .pager-links { justify-content: center; }

        table.adm-table thead { display: none; }
        table.adm-table, table.adm-table tbody, table.adm-table tr, table.adm-table td { display: block; width: 100%; }
        table.adm-table tbody tr {
            margin: 10px;
            width: calc(100% - 20px);
            border: 1px solid var(--adm-border);
            border-radius: 12px;
            background: #fff;
            padding: 6px 12px;
            box-shadow: 0 1px 2px rgba(15,23,42,.04);
        }
        table.adm-table tbody tr:hover { background: #fff; }
        table.adm-table tbody td {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 9px 0;
            border-bottom: 1px solid #f1f5f9;
            text-align: right !important;
        }
        table.adm-table tbody td:last-child { border-bottom: 0; }
        table.adm-table tbody td::before {
            content: attr(data-label);
            font-size: .74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--adm-muted);
            text-align: left;
            flex-shrink: 0;
            padding-top: 2px;
        }
    }
</style>
@endpush

@section('content')
    @php $tz = config('checkin.display_timezone'); @endphp

    <header class="adm-header">
        <div class="adm-brand">
            <div class="adm-logo"><img src="{{ asset('images/cbvh-logo.png') }}" alt="CBVH"></div>
            <div>
                <h1 class="adm-title">CBVH Device Check-in</h1>
                <p class="adm-subtitle">Guest Wi-Fi Monitor — Online/Offline Sessions &amp; Suspected Staff Detector</p>
            </div>
        </div>
        <div class="adm-actions">
            <form method="POST" action="{{ route('admin.sync-mode') }}" style="margin:0">
                @csrf
                <input type="hidden" name="mode" value="{{ $autoSync ? 'manual' : 'auto' }}">
                <button type="submit" class="a-btn a-btn-ghost">
                    @if ($autoSync)
                        <span class="pill-dot" style="color:#10b981"></span> Auto Sync: ON
                    @else
                        <span class="pill-dot" style="color:#f59e0b"></span> Manual Mode
                    @endif
                </button>
            </form>
            <form method="POST" action="{{ route('admin.sync-now') }}" style="margin:0">
                @csrf
                <button type="submit" class="a-btn a-btn-ghost">Sync now</button>
            </form>
            <a class="a-btn a-btn-primary" href="{{ route('admin.guest.export', ['filter' => $filter, 'q' => $q]) }}">Export Time Log CSV</a>
            <form method="POST" action="{{ route('admin.logout') }}" style="margin:0">
                @csrf
                <button type="submit" class="a-btn a-btn-ghost">Sign out</button>
            </form>
        </div>
    </header>

    <nav class="adm-nav" aria-label="Admin sections">
        <a href="{{ route('admin') }}" class="adm-nav-tab">Registered Devices</a>
        <a href="{{ route('admin.guest') }}" class="adm-nav-tab {{ $filter !== 'suspect' ? 'active' : '' }}">Guest Wi-Fi Monitor</a>
        <a href="{{ route('admin.guest', ['filter' => 'suspect']) }}" class="adm-nav-tab {{ $filter === 'suspect' ? 'active' : '' }}">
            Suspected Staff
            @if ($counts['suspect'] > 0)
                <span class="pill pill-err" style="margin-left:4px;padding:1px 7px">{{ $counts['suspect'] }}</span>
            @endif
        </a>
        <a href="{{ route('admin.guest.report') }}" class="adm-nav-tab">Weekly Report</a>
    </nav>

    @if (session('status'))
        <div class="adm-alert adm-alert-ok"><span>{{ session('status') }}</span></div>
    @endif
    @if (session('error'))
        <div class="adm-alert adm-alert-err"><span>{{ session('error') }}</span></div>
    @endif

    @if (! $autoSync)
        <div class="adm-alert" style="background:var(--adm-warn-bg);color:var(--adm-warn-fg);border-color:var(--adm-warn-bd)">
            <span><strong>Auto Sync is currently paused (Manual Mode).</strong> Turn on Auto Sync so online/offline timestamps are recorded every minute.</span>
        </div>
    @endif

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Online Now (Guest)</span>
                <span class="pill pill-ok"><span class="pill-dot"></span>Live</span>
            </div>
            <div class="kpi-value">{{ number_format($counts['online']) }}</div>
            <div class="kpi-sub">Active on {{ implode(', ', config('checkin.guest_ssids')) }}</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Suspected Staff</span>
                @if ($counts['suspect'] > 0)
                    <span class="pill pill-err">Review</span>
                @else
                    <span class="pill pill-ok">Clean</span>
                @endif
            </div>
            <div class="kpi-value">{{ number_format($counts['suspect']) }}</div>
            <div class="kpi-sub">{{ $consecutiveThreshold }}d streak · {{ $frequencyThreshold }}x/day · &gt;{{ \App\Services\GuestMonitor::formatDuration($duration3dThreshold) }} / 3d</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Guest Devices Today</span>
                <span class="pill pill-info">Today</span>
            </div>
            <div class="kpi-value">{{ number_format($counts['todayDevices']) }}</div>
            <div class="kpi-sub">{{ number_format($counts['all']) }} seen in last 14 days</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Trusted / Blocked</span>
                <span class="pill pill-slate">Rules</span>
            </div>
            <div class="kpi-value">{{ $counts['trusted'] }} / {{ $counts['blocked'] }}</div>
            <div class="kpi-sub">
                @if ($lastSyncedAt)
                    Last synced {{ $lastSyncedAt->timezone($tz)->format('H:i:s') }}
                @else
                    Waiting for first sync
                @endif
            </div>
        </div>
    </section>

    <section class="panel">
        <form method="GET" action="{{ route('admin.guest') }}" class="toolbar" id="guest-filter-form">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="dir" value="{{ $dir }}">

            <div class="search-box">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input class="search-input" type="search" name="q" value="{{ $q }}" placeholder="Search MAC, IP, AP, device, OS or note…">
                <button type="submit" class="a-btn a-btn-primary a-btn-sm">Search</button>
                @if ($q !== '')
                    <a href="{{ route('admin.guest', ['filter' => $filter, 'per_page' => $perPage]) }}" class="a-btn a-btn-ghost a-btn-sm">Clear</a>
                @endif
            </div>

            <div class="filter-group">
                <a class="filter-tab {{ $filter === 'all' ? 'active' : '' }}" href="{{ route('admin.guest', ['q' => $q, 'filter' => 'all', 'per_page' => $perPage]) }}">All ({{ $counts['all'] }})</a>
                <a class="filter-tab {{ $filter === 'suspect' ? 'active' : '' }}" href="{{ route('admin.guest', ['q' => $q, 'filter' => 'suspect', 'per_page' => $perPage]) }}">Suspicious ({{ $counts['suspect'] }})</a>
                <a class="filter-tab {{ $filter === 'online' ? 'active' : '' }}" href="{{ route('admin.guest', ['q' => $q, 'filter' => 'online', 'per_page' => $perPage]) }}">Online Now ({{ $counts['online'] }})</a>
                <a class="filter-tab {{ $filter === 'trusted' ? 'active' : '' }}" href="{{ route('admin.guest', ['q' => $q, 'filter' => 'trusted', 'per_page' => $perPage]) }}">Trusted ({{ $counts['trusted'] }})</a>
                <a class="filter-tab {{ $filter === 'blocked' ? 'active' : '' }}" href="{{ route('admin.guest', ['q' => $q, 'filter' => 'blocked', 'per_page' => $perPage]) }}">Blocked ({{ $counts['blocked'] }})</a>

                <select name="per_page" class="per-page-select" onchange="document.getElementById('guest-filter-form').submit()">
                    @foreach ([15, 25, 50, 100] as $n)
                        <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }} / page</option>
                    @endforeach
                </select>
            </div>
        </form>

        @php
            $sortUrl = function (string $col) use ($q, $filter, $perPage, $sort, $dir) {
                $nextDir = ($sort === $col && $dir === 'desc') ? 'asc' : 'desc';

                return route('admin.guest', ['q' => $q, 'filter' => $filter, 'per_page' => $perPage, 'sort' => $col, 'dir' => $nextDir]);
            };
            $sortArrow = fn (string $col) => $sort === $col ? ($dir === 'asc' ? '▲' : '▼') : '⇅';
        @endphp
        <div class="table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th><a class="th-sort {{ $sort === 'online' ? 'active' : '' }}" href="{{ $sortUrl('online') }}">Status <span>{{ $sortArrow('online') }}</span></a></th>
                        <th><a class="th-sort {{ $sort === 'suspect' ? 'active' : '' }}" href="{{ $sortUrl('suspect') }}">Assessment <span>{{ $sortArrow('suspect') }}</span></a></th>
                        <th><a class="th-sort {{ $sort === 'mac' ? 'active' : '' }}" href="{{ $sortUrl('mac') }}">MAC / Device <span>{{ $sortArrow('mac') }}</span></a></th>
                        <th><a class="th-sort {{ $sort === 'ap' ? 'active' : '' }}" href="{{ $sortUrl('ap') }}">Last IP / AP <span>{{ $sortArrow('ap') }}</span></a></th>
                        <th><a class="th-sort {{ $sort === 'today_minutes' ? 'active' : '' }}" href="{{ $sortUrl('today_minutes') }}">Today's Sessions (Online &rarr; Offline) <span>{{ $sortArrow('today_minutes') }}</span></a></th>
                        <th><a class="th-sort {{ $sort === 'days_seen' ? 'active' : '' }}" href="{{ $sortUrl('days_seen') }}">14-Day History <span>{{ $sortArrow('days_seen') }}</span></a></th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($guests as $g)
                    <tr>
                        <td data-label="Status">
                            @if ($g['is_online'])
                                <span class="pill pill-ok"><span class="pill-dot"></span>Online</span>
                                <div class="sub-line">since {{ $g['started_at']->timezone($tz)->format('H:i') }}</div>
                            @else
                                <span class="pill pill-slate">Offline</span>
                                <div class="sub-line">{{ $g['last_seen_at']->timezone($tz)->format('m-d H:i') }}</div>
                            @endif
                        </td>
                        <td data-label="Assessment">
                            @if ($g['status'] === 'blocked')
                                <span class="pill pill-err">Blocked</span>
                            @elseif ($g['status'] === 'trusted')
                                <span class="pill pill-info">Trusted Guest</span>
                            @elseif ($g['is_suspicious'])
                                <span class="pill pill-err">Suspected Staff</span>
                                <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:4px">
                                    @foreach ($g['suspect_reasons'] as $reason)
                                        <span class="pill pill-warn" style="font-size:.7rem;padding:2px 7px">{{ $reason }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="pill pill-slate">Normal</span>
                            @endif
                            @if ($g['note'])
                                <div class="sub-line">{{ $g['note'] }}</div>
                            @endif
                        </td>
                        <td data-label="MAC / Device">
                            <span class="mac-chip">{{ $g['mac'] }}</span>
                            <div class="sub-line">{{ trim(($g['manufacturer'] ?? '').' '.($g['os'] ?? '')) ?: 'Unknown device' }}{{ $g['description'] ? ' · '.$g['description'] : '' }}</div>
                        </td>
                        <td data-label="Last IP / AP">
                            <div class="mono" style="font-size:.82rem">{{ $g['ip'] ?? '—' }}</div>
                            <div class="sub-line">{{ $g['ssid'] }} · {{ $g['ap_name'] ?? '—' }}</div>
                        </td>
                        <td data-label="Today's Sessions">
                            @if ($g['today_timeline'] !== [])
                                @php
                                    $allSegs = array_reverse($g['today_timeline']);
                                    $previewSegs = array_slice($allSegs, 0, 3);
                                    $extraSegs = array_slice($allSegs, 3);
                                @endphp
                                <div>
                                    @foreach ($previewSegs as $seg)
                                        <span class="sess-chip {{ $seg['online'] ? 'live' : '' }}" title="{{ $seg['ap'] ?? '' }}">
                                            {{ $seg['start'] }}–{{ $seg['end'] }} ({{ \App\Services\GuestMonitor::formatDuration($seg['minutes']) }})
                                        </span>
                                    @endforeach
                                    @if (count($extraSegs) > 0)
                                        <span class="sess-extra">
                                            @foreach ($extraSegs as $seg)
                                                <span class="sess-chip {{ $seg['online'] ? 'live' : '' }}" title="{{ $seg['ap'] ?? '' }}">
                                                    {{ $seg['start'] }}–{{ $seg['end'] }} ({{ \App\Services\GuestMonitor::formatDuration($seg['minutes']) }})
                                                </span>
                                            @endforeach
                                        </span>
                                        <button type="button" class="sess-more-btn" data-count="{{ count($extraSegs) }}">+{{ count($extraSegs) }} more</button>
                                    @endif
                                </div>
                                <div class="sub-line">Total today: <strong>{{ $g['today_duration'] }}</strong> · {{ count($allSegs) }} {{ count($allSegs) === 1 ? 'session' : 'sessions' }}</div>
                            @else
                                <span class="sub-line">No sessions today</span>
                            @endif
                        </td>
                        <td data-label="14-Day History">
                            <strong>{{ $g['days_seen'] }} day(s)</strong>
                            <div class="sub-line">{{ $g['total_duration_14d'] }} total</div>
                        </td>
                        <td data-label="Actions" style="text-align:right;white-space:nowrap">
                            <button
                                type="button"
                                class="a-btn a-btn-ghost a-btn-sm btn-guest-edit"
                                data-url="{{ route('admin.guest.update', $g['mac']) }}"
                                data-mac="{{ $g['mac'] }}"
                                data-status="{{ $g['status'] }}"
                                data-note="{{ $g['note'] ?? '' }}"
                            >Label</button>

                            @if ($g['status'] !== 'blocked')
                                <form method="POST" action="{{ route('admin.guest.policy', $g['mac']) }}" style="display:inline" onsubmit="return confirm('Block {{ $g['mac'] }} in Meraki ({{ $g['ssid'] }})?')">
                                    @csrf
                                    <input type="hidden" name="network_id" value="{{ $g['network_id'] }}">
                                    <input type="hidden" name="policy" value="Blocked">
                                    <button type="submit" class="a-btn a-btn-danger a-btn-sm">Block</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.guest.policy', $g['mac']) }}" style="display:inline">
                                    @csrf
                                    <input type="hidden" name="network_id" value="{{ $g['network_id'] }}">
                                    <input type="hidden" name="policy" value="Normal">
                                    <button type="submit" class="a-btn a-btn-ghost a-btn-sm">Unblock</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;padding:42px 16px;color:var(--adm-muted)">
                            No Guest Wi-Fi sessions recorded yet. Enable <strong>Auto Sync</strong> (or click <strong>Sync now</strong>) to start logging.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @include('partials.pager', ['paginator' => $guests, 'label' => 'devices'])
    </section>

    <div class="modal-backdrop" id="guest-modal" aria-hidden="true">
        <div class="modal-card">
            <div class="modal-head">
                <h2>Label Guest Device (<span class="mono" id="gm-mac"></span>)</h2>
                <button type="button" class="a-btn a-btn-ghost a-btn-sm" id="gm-close">&times;</button>
            </div>
            <form method="POST" id="gm-form">
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <div class="field">
                        <label for="gm-status">Classification</label>
                        <select id="gm-status" name="status">
                            <option value="watch">Watch (auto-flag if long stay / multi-day)</option>
                            <option value="trusted">Trusted Guest / Vendor (never flag)</option>
                            <option value="blocked">Blocked</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="gm-note">Note (optional)</label>
                        <input type="text" id="gm-note" name="note" maxlength="200" placeholder="e.g. Regular vendor, 2F suspect staff">
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="a-btn a-btn-ghost" id="gm-cancel">Cancel</button>
                    <button type="submit" class="a-btn a-btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const modal = document.getElementById('guest-modal');
    const form = document.getElementById('gm-form');
    const close = () => modal.classList.remove('open');

    document.querySelectorAll('.btn-guest-edit').forEach((btn) => {
        btn.addEventListener('click', () => {
            form.action = btn.dataset.url;
            document.getElementById('gm-mac').textContent = btn.dataset.mac;
            document.getElementById('gm-status').value = btn.dataset.status || 'watch';
            document.getElementById('gm-note').value = btn.dataset.note || '';
            modal.classList.add('open');
        });
    });

    document.getElementById('gm-close').addEventListener('click', close);
    document.getElementById('gm-cancel').addEventListener('click', close);
    modal.addEventListener('click', (e) => { if (e.target === modal) close(); });

    document.querySelectorAll('.sess-more-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const extra = btn.previousElementSibling;
            const open = extra.classList.toggle('open');
            btn.textContent = open ? 'Show less' : '+' + btn.dataset.count + ' more';
        });
    });
})();
</script>
@endpush
