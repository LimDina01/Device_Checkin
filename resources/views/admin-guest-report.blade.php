@extends('layouts.app')
@section('title', 'Weekly Suspected Staff Report — CBVH Device Check-in')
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
    .a-btn-sm { padding: 6px 11px; font-size: .8rem; border-radius: 8px; }

    .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
    @media (max-width: 1024px) { .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 560px) { .kpi-grid { grid-template-columns: 1fr; } }
    .kpi-card { background: var(--adm-surface); border: 1px solid var(--adm-border); border-radius: var(--adm-radius); padding: 16px 18px; box-shadow: var(--adm-shadow); display: flex; flex-direction: column; gap: 8px; }
    .kpi-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .kpi-label { font-size: .78rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--adm-muted); }
    .kpi-value { font-size: 1.75rem; font-weight: 700; letter-spacing: -.03em; line-height: 1.1; }
    .kpi-sub { font-size: .82rem; color: var(--adm-muted); }

    .pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px; font-size: .75rem; font-weight: 600; border: 1px solid transparent; line-height: 1.3; white-space: nowrap; }
    .pill-ok { background: var(--adm-ok-bg); color: var(--adm-ok-fg); border-color: var(--adm-ok-bd); }
    .pill-warn { background: var(--adm-warn-bg); color: var(--adm-warn-fg); border-color: var(--adm-warn-bd); }
    .pill-err { background: var(--adm-err-bg); color: var(--adm-err-fg); border-color: var(--adm-err-bd); }
    .pill-info { background: var(--adm-info-bg); color: var(--adm-info-fg); border-color: var(--adm-info-bd); }
    .pill-slate { background: var(--adm-slate-bg); color: var(--adm-slate-fg); border-color: var(--adm-slate-bd); }

    .panel { background: var(--adm-surface); border: 1px solid var(--adm-border); border-radius: var(--adm-radius); box-shadow: var(--adm-shadow); overflow: hidden; }
    .toolbar { padding: 14px 18px; border-bottom: 1px solid var(--adm-border); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; background: #fafcff; }
    .week-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .search-box { display: flex; align-items: center; gap: 8px; flex: 1; min-width: 220px; max-width: 360px; }
    .search-input { width: 100% !important; padding: 8px 12px; border: 1px solid var(--adm-border); border-radius: 10px; font-size: .86rem; background: #fff; color: var(--adm-text); }
    .per-page-select { padding: 7px 10px; border: 1px solid var(--adm-border); border-radius: 9px; font-size: .82rem; background: #fff; color: var(--adm-text); }

    .table-wrap { overflow-x: auto; }
    table.adm-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
    table.adm-table thead th { background: #f8fafc; color: var(--adm-muted); font-size: .74rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; padding: 11px 14px; border-bottom: 1px solid var(--adm-border); white-space: nowrap; }
    table.adm-table tbody td { padding: 13px 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    table.adm-table tbody tr:hover { background: #f8fafc; }
    .sub-line { font-size: .78rem; color: var(--adm-muted); margin-top: 2px; line-height: 1.3; }
    .mac-link { display: inline-flex; padding: 4px 8px; border-radius: 7px; background: #f1f5f9; border: 1px solid #e2e8f0; font-family: ui-monospace, Consolas, monospace; font-size: .8rem; color: #0f172a; text-decoration: none; }
    .mac-link:hover { background: #e0e7ff; border-color: #c7d2fe; color: #1d4ed8; }

    .pager { padding: 14px 18px; border-top: 1px solid var(--adm-border); background: #fafcff; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; font-size: .84rem; color: var(--adm-muted); }
    .pager-links { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
    .page-btn { min-width: 34px; height: 34px; padding: 0 10px; border-radius: 8px; border: 1px solid var(--adm-border); background: #fff; color: var(--adm-text); font-size: .83rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
    .page-btn.active { background: var(--adm-accent); color: #fff; border-color: var(--adm-accent); }
    .page-btn.disabled { opacity: .45; pointer-events: none; }
    .page-dots { padding: 0 6px; color: var(--adm-muted); }

    @media (max-width: 860px) {
        .wrap.admin-shell { padding: 14px 12px 48px; }
        .adm-nav { overflow-x: auto; flex-wrap: nowrap; }
        .adm-nav-tab { white-space: nowrap; }
        table.adm-table thead { display: none; }
        table.adm-table, table.adm-table tbody, table.adm-table tr, table.adm-table td { display: block; width: 100%; }
        table.adm-table tbody tr { margin: 10px; width: calc(100% - 20px); border: 1px solid var(--adm-border); border-radius: 12px; background: #fff; padding: 6px 12px; }
        table.adm-table tbody td { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid #f1f5f9; text-align: right !important; }
        table.adm-table tbody td:last-child { border-bottom: 0; }
        table.adm-table tbody td::before { content: attr(data-label); font-size: .74rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--adm-muted); text-align: left; flex-shrink: 0; padding-top: 2px; }
    }
</style>
@endpush

@section('content')
    <header class="adm-header">
        <div class="adm-brand">
            <div class="adm-logo"><img src="{{ asset('images/cbvh-logo.png') }}" alt="CBVH"></div>
            <div>
                <h1 class="adm-title">Weekly Suspected Staff Report</h1>
                <p class="adm-subtitle">Week of <strong>{{ $weekStart->format('D, d M Y') }}</strong> &rarr; <strong>{{ $weekEnd->format('D, d M Y') }}</strong></p>
            </div>
        </div>
        <div class="adm-actions">
            <a class="a-btn a-btn-primary" href="{{ route('admin.guest.report.export', ['week' => $weekStart->toDateString()]) }}">Export Summary CSV</a>
            <a class="a-btn a-btn-ghost" href="{{ route('admin.guest.report.export-detail', ['week' => $weekStart->toDateString()]) }}">Export Detail CSV</a>
            <form method="POST" action="{{ route('admin.logout') }}" style="margin:0">
                @csrf
                <button type="submit" class="a-btn a-btn-ghost">Sign out</button>
            </form>
        </div>
    </header>

    <nav class="adm-nav" aria-label="Admin sections">
        <a href="{{ route('admin') }}" class="adm-nav-tab">Registered Devices</a>
        <a href="{{ route('admin.guest') }}" class="adm-nav-tab">Guest Wi-Fi Monitor</a>
        <a href="{{ route('admin.guest', ['filter' => 'suspect']) }}" class="adm-nav-tab">
            Suspected Staff
            @if ($suspectCount > 0)
                <span class="pill pill-err" style="margin-left:4px;padding:1px 7px">{{ $suspectCount }}</span>
            @endif
        </a>
        <a href="{{ route('admin.guest.report') }}" class="adm-nav-tab active">Weekly Report</a>
    </nav>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-top"><span class="kpi-label">Total Flagged (Week)</span><span class="pill pill-err">Summary</span></div>
            <div class="kpi-value">{{ number_format($allCount) }}</div>
            <div class="kpi-sub">Excluding Trusted Guest / Vendors</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-top"><span class="kpi-label">Consecutive Days</span><span class="pill pill-warn">6+ days</span></div>
            <div class="kpi-value">{{ number_format($counts['consecutive']) }}</div>
            <div class="kpi-sub">Connected 6+ consecutive days</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-top"><span class="kpi-label">Connection Frequency</span><span class="pill pill-warn">6+ times/day</span></div>
            <div class="kpi-value">{{ number_format($counts['frequency']) }}</div>
            <div class="kpi-sub">6+ connections on any single day</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-top"><span class="kpi-label">Usage Duration</span><span class="pill pill-warn">&gt;9h / 3 days</span></div>
            <div class="kpi-value">{{ number_format($counts['duration']) }}</div>
            <div class="kpi-sub">Exceeded 9 hours in any 3-day window</div>
        </div>
    </section>

    <section class="panel">
        <div class="toolbar">
            <div class="week-bar">
                <a class="a-btn a-btn-ghost a-btn-sm" href="{{ route('admin.guest.report', ['week' => $prevWeek]) }}">&larr; Prev Week</a>
                <a class="a-btn a-btn-ghost a-btn-sm" href="{{ route('admin.guest.report', ['week' => $lastWeek]) }}">Last Week</a>
                <a class="a-btn a-btn-ghost a-btn-sm" href="{{ route('admin.guest.report', ['week' => $thisWeek]) }}">This Week</a>
                <a class="a-btn a-btn-ghost a-btn-sm" href="{{ route('admin.guest.report', ['week' => $nextWeek]) }}">Next Week &rarr;</a>
            </div>

            <form method="GET" action="{{ route('admin.guest.report') }}" class="search-box" id="report-form">
                <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">
                <input class="search-input" type="search" name="q" value="{{ $q }}" placeholder="Search MAC, AP, device, category…">
                <select name="per_page" class="per-page-select" onchange="document.getElementById('report-form').submit()">
                    @foreach ([15, 25, 50, 100] as $n)
                        <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }} / page</option>
                    @endforeach
                </select>
                <button type="submit" class="a-btn a-btn-primary a-btn-sm">Search</button>
            </form>
        </div>

        <div class="table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>MAC / Device</th>
                        <th>Main AP</th>
                        <th>Matched Categories</th>
                        <th>Consecutive Days (6+)</th>
                        <th>High-Freq Days (6+ times)</th>
                        <th>3-Day Usage (&gt;9h)</th>
                        <th>Total Week</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($rows as $r)
                    <tr>
                        <td data-label="MAC / Device">
                            <a class="mac-link" href="{{ route('admin.guest', ['q' => $r['mac']]) }}" title="Inspect this MAC in Guest Monitor">{{ $r['mac'] }}</a>
                            <div class="sub-line">{{ trim(($r['manufacturer'] ?? '').' '.($r['os'] ?? '')) ?: 'Unknown device' }}{{ $r['description'] ? ' · '.$r['description'] : '' }}</div>
                            @if ($r['note'])
                                <div class="sub-line">{{ $r['note'] }}</div>
                            @endif
                        </td>
                        <td data-label="Main AP">
                            <div style="font-weight:600">{{ $r['main_ap'] ?? '—' }}</div>
                            <div class="sub-line mono">{{ $r['ip'] ?? '—' }}</div>
                        </td>
                        <td data-label="Categories">
                            <div style="display:flex;flex-wrap:wrap;gap:4px">
                                @foreach ($r['categories'] as $cat)
                                    <span class="pill pill-err" style="font-size:.72rem">{{ $cat }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td data-label="Consecutive Days">
                            @if ($r['hit_consecutive'])
                                <strong>{{ $r['consecutive_label'] }}</strong>
                            @else
                                <span class="sub-line">—</span>
                            @endif
                        </td>
                        <td data-label="High-Freq Days">
                            @if ($r['hit_frequency'])
                                <strong>{{ $r['high_freq_label'] }}</strong>
                            @else
                                <span class="sub-line">—</span>
                            @endif
                        </td>
                        <td data-label="3-Day Usage">
                            @if ($r['hit_duration'])
                                <strong>{{ $r['over_3d_label'] }}</strong>
                            @else
                                <span class="sub-line">—</span>
                            @endif
                        </td>
                        <td data-label="Total Week">
                            <strong>{{ $r['total_duration'] }}</strong>
                            <div class="sub-line">{{ $r['days_seen'] }}d · {{ $r['total_sessions'] }} sessions</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;padding:42px 16px;color:var(--adm-muted)">
                            No suspected staff detected for this week.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @include('partials.pager', ['paginator' => $rows, 'label' => 'flagged devices'])
    </section>
@endsection
