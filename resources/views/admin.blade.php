@extends('layouts.app')
@section('title', 'Devices — CBVH Device Check-in')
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

    body {
        background: var(--adm-bg);
        color: var(--adm-text);
        -webkit-font-smoothing: antialiased;
    }

    .wrap.admin-shell {
        max-width: 1380px;
        padding: 24px 24px 64px;
    }

    /* Reset base button/input full-width rules inside admin */
    .admin-shell button,
    .admin-shell .btn,
    .admin-shell input,
    .admin-shell select {
        width: auto;
        margin: 0;
        font-family: inherit;
    }

    /* Header */
    .adm-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 22px;
    }
    .adm-brand {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .adm-logo {
        width: 56px;
        height: 56px;
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid var(--adm-border);
        padding: 4px;
        display: grid;
        place-items: center;
        box-shadow: var(--adm-shadow);
        flex-shrink: 0;
    }
    .adm-logo img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    .adm-title {
        font-size: 1.45rem;
        font-weight: 700;
        letter-spacing: -.02em;
        margin: 0;
        line-height: 1.2;
    }
    .adm-subtitle {
        font-size: .88rem;
        color: var(--adm-muted);
        margin: 2px 0 0;
    }
    .adm-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }
    .adm-nav {
        display: flex;
        gap: 6px;
        margin-bottom: 18px;
        border-bottom: 1px solid var(--adm-border);
        padding-bottom: 10px;
    }
    .adm-nav-tab {
        padding: 8px 14px;
        border-radius: 10px;
        font-size: .875rem;
        font-weight: 600;
        text-decoration: none;
        color: var(--adm-muted);
        border: 1px solid transparent;
    }
    .adm-nav-tab:hover { background: #e2e8f0; color: var(--adm-text); }
    .adm-nav-tab.active {
        background: var(--adm-surface);
        color: var(--adm-accent);
        border-color: var(--adm-border);
        box-shadow: 0 1px 2px rgba(15,23,42,.05);
    }

    /* Buttons */
    .a-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 15px;
        border-radius: 10px;
        font-size: .875rem;
        font-weight: 600;
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
        transition: all .15s ease;
        line-height: 1.2;
        white-space: nowrap;
    }
    .a-btn-primary {
        background: var(--adm-accent);
        color: #fff;
        box-shadow: 0 1px 2px rgba(37,99,235,.25);
    }
    .a-btn-primary:hover { background: var(--adm-accent-hover); transform: translateY(-1px); }
    .a-btn-ghost {
        background: var(--adm-surface);
        color: var(--adm-text);
        border-color: var(--adm-border);
    }
    .a-btn-ghost:hover { background: #f8fafc; border-color: #cbd5e1; }
    .a-btn-danger {
        background: var(--adm-err-bg);
        color: var(--adm-err-fg);
        border-color: var(--adm-err-bd);
    }
    .a-btn-danger:hover { background: #fee2e2; }
    .a-btn-sm {
        padding: 6px 11px;
        font-size: .8rem;
        border-radius: 8px;
    }

    /* Flash banners */
    .adm-alert {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 16px;
        border-radius: 12px;
        margin-bottom: 18px;
        font-size: .9rem;
        font-weight: 500;
        border: 1px solid;
    }
    .adm-alert-ok { background: var(--adm-ok-bg); color: var(--adm-ok-fg); border-color: var(--adm-ok-bd); }
    .adm-alert-err { background: var(--adm-err-bg); color: var(--adm-err-fg); border-color: var(--adm-err-bd); }

    /* KPI Stats Grid */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    @media (max-width: 1024px) { .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 560px) { .kpi-grid { grid-template-columns: 1fr; } }

    .kpi-card {
        background: var(--adm-surface);
        border: 1px solid var(--adm-border);
        border-radius: var(--adm-radius);
        padding: 16px 18px;
        box-shadow: var(--adm-shadow);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 8px;
    }
    .kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .kpi-label {
        font-size: .78rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--adm-muted);
    }
    .kpi-value {
        font-size: 1.75rem;
        font-weight: 700;
        letter-spacing: -.03em;
        line-height: 1.1;
    }
    .kpi-sub {
        font-size: .82rem;
        color: var(--adm-muted);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
    }
    .kpi-bar {
        height: 5px;
        border-radius: 99px;
        background: #e2e8f0;
        overflow: hidden;
        margin-top: 2px;
    }
    .kpi-bar > span {
        display: block;
        height: 100%;
        border-radius: 99px;
        background: linear-gradient(90deg, #10b981, #059669);
    }

    /* Pills / Badges */
    .pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: .75rem;
        font-weight: 600;
        border: 1px solid transparent;
        line-height: 1.3;
        white-space: nowrap;
    }
    .pill-dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .pill-ok { background: var(--adm-ok-bg); color: var(--adm-ok-fg); border-color: var(--adm-ok-bd); }
    .pill-warn { background: var(--adm-warn-bg); color: var(--adm-warn-fg); border-color: var(--adm-warn-bd); }
    .pill-err { background: var(--adm-err-bg); color: var(--adm-err-fg); border-color: var(--adm-err-bd); }
    .pill-info { background: var(--adm-info-bg); color: var(--adm-info-fg); border-color: var(--adm-info-bd); }
    .pill-slate { background: var(--adm-slate-bg); color: var(--adm-slate-fg); border-color: var(--adm-slate-bd); }

    /* Main Panel */
    .panel {
        background: var(--adm-surface);
        border: 1px solid var(--adm-border);
        border-radius: var(--adm-radius);
        box-shadow: var(--adm-shadow);
        overflow: hidden;
    }

    /* Toolbar */
    .toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--adm-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #fafcff;
    }
    .search-box {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 1;
        min-width: 260px;
        max-width: 480px;
        position: relative;
    }
    .search-box svg {
        position: absolute;
        left: 12px;
        color: var(--adm-muted);
        pointer-events: none;
    }
    .search-input {
        width: 100% !important;
        padding: 9px 12px 9px 36px;
        border: 1px solid var(--adm-border);
        border-radius: 10px;
        font-size: .88rem;
        background: #fff;
        color: var(--adm-text);
        transition: border-color .15s, box-shadow .15s;
    }
    .search-input:focus {
        outline: none;
        border-color: var(--adm-accent);
        box-shadow: 0 0 0 3px rgba(37,99,235,.12);
    }

    .filter-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .filter-tab {
        padding: 7px 12px;
        border-radius: 9px;
        font-size: .82rem;
        font-weight: 600;
        color: var(--adm-muted);
        text-decoration: none;
        border: 1px solid transparent;
        transition: all .15s;
    }
    .filter-tab:hover { background: #e2e8f0; color: var(--adm-text); }
    .filter-tab.active {
        background: var(--adm-accent-soft);
        color: var(--adm-accent);
        border-color: var(--adm-info-bd);
    }
    .filter-count {
        font-size: .74rem;
        opacity: .75;
        margin-left: 3px;
    }

    .per-page-select {
        padding: 7px 10px;
        border: 1px solid var(--adm-border);
        border-radius: 9px;
        font-size: .82rem;
        font-weight: 500;
        background: #fff;
        color: var(--adm-text);
        cursor: pointer;
    }

    /* Table */
    .table-wrap { overflow-x: auto; }
    table.adm-table {
        width: 100%;
        border-collapse: collapse;
        font-size: .875rem;
    }
    table.adm-table thead th {
        background: #f8fafc;
        color: var(--adm-muted);
        font-size: .74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        padding: 11px 14px;
        border-bottom: 1px solid var(--adm-border);
        white-space: nowrap;
        position: sticky;
        top: 0;
        z-index: 1;
    }
    table.adm-table tbody td {
        padding: 13px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    table.adm-table tbody tr {
        transition: background .12s;
    }
    table.adm-table tbody tr:hover {
        background: #f8fafc;
    }
    table.adm-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .person-cell {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 170px;
    }
    .avatar {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: linear-gradient(135deg, #dbeafe, #e0e7ff);
        color: #1e40af;
        font-weight: 700;
        font-size: .8rem;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }
    .person-name { font-weight: 600; color: var(--adm-text); line-height: 1.25; }
    .sub-line { font-size: .78rem; color: var(--adm-muted); margin-top: 2px; line-height: 1.3; }

    .mac-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 8px;
        border-radius: 7px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
        font-size: .8rem;
        color: #0f172a;
        cursor: pointer;
        transition: all .15s;
    }
    .mac-chip:hover {
        background: #e0e7ff;
        border-color: #c7d2fe;
        color: #1d4ed8;
    }

    .note-trunc {
        max-width: 230px;
        font-size: .78rem;
        color: var(--adm-muted);
        margin-top: 3px;
        line-height: 1.3;
    }

    /* Pagination */
    .pager {
        padding: 14px 18px;
        border-top: 1px solid var(--adm-border);
        background: #fafcff;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: .84rem;
        color: var(--adm-muted);
    }
    .pager-links {
        display: flex;
        align-items: center;
        gap: 4px;
        flex-wrap: wrap;
    }
    .page-btn {
        min-width: 34px;
        height: 34px;
        padding: 0 10px;
        border-radius: 8px;
        border: 1px solid var(--adm-border);
        background: #fff;
        color: var(--adm-text);
        font-size: .83rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all .12s;
    }
    .page-btn:hover { background: #f1f5f9; border-color: #cbd5e1; }
    .page-btn.active {
        background: var(--adm-accent);
        color: #fff;
        border-color: var(--adm-accent);
    }
    .page-btn.disabled {
        opacity: .45;
        pointer-events: none;
    }
    .page-dots { padding: 0 6px; color: var(--adm-muted); }

    /* Modal */
    .modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15,23,42,.52);
        backdrop-filter: blur(3px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        z-index: 50;
    }
    .modal-backdrop.open { display: flex; }
    .modal-card {
        width: 100%;
        max-width: 480px;
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 20px 50px rgba(15,23,42,.25);
        border: 1px solid var(--adm-border);
        overflow: hidden;
        animation: modalIn .16s ease-out;
    }
    @keyframes modalIn {
        from { opacity: 0; transform: translateY(8px) scale(.98); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .modal-head {
        padding: 16px 20px;
        border-bottom: 1px solid var(--adm-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .modal-head h2 { margin: 0; font-size: 1.08rem; font-weight: 700; }
    .modal-close {
        background: transparent;
        border: 0;
        color: var(--adm-muted);
        font-size: 1.35rem;
        line-height: 1;
        padding: 4px 8px;
        border-radius: 8px;
        cursor: pointer;
    }
    .modal-close:hover { background: #f1f5f9; color: var(--adm-text); }
    .modal-body { padding: 18px 20px; }
    .field { margin-bottom: 14px; }
    .field label {
        display: block;
        font-size: .82rem;
        font-weight: 600;
        color: var(--adm-text);
        margin: 0 0 5px;
    }
    .field input[type="text"] {
        width: 100% !important;
        padding: 10px 12px;
        border: 1px solid var(--adm-border);
        border-radius: 10px;
        font-size: .92rem;
        background: #fff;
        color: var(--adm-text);
    }
    .field input[type="text"]:focus {
        outline: none;
        border-color: var(--adm-accent);
        box-shadow: 0 0 0 3px rgba(37,99,235,.12);
    }
    .field-hint { font-size: .77rem; color: var(--adm-muted); margin-top: 4px; }
    .check-row {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 10px 12px;
        background: #f8fafc;
        border: 1px solid var(--adm-border);
        border-radius: 10px;
        font-size: .85rem;
        cursor: pointer;
    }
    .check-row input { width: 16px !important; height: 16px; accent-color: var(--adm-accent); }
    .modal-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        padding: 10px 12px;
        background: #f8fafc;
        border-radius: 10px;
        margin-bottom: 14px;
        font-size: .8rem;
        color: var(--adm-muted);
    }
    .modal-foot {
        padding: 14px 20px;
        border-top: 1px solid var(--adm-border);
        background: #fafcff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    /* Toast */
    .toast {
        position: fixed;
        bottom: 22px;
        right: 22px;
        background: #0f172a;
        color: #fff;
        padding: 10px 15px;
        border-radius: 10px;
        font-size: .84rem;
        font-weight: 500;
        box-shadow: 0 10px 25px rgba(15,23,42,.25);
        opacity: 0;
        transform: translateY(8px);
        pointer-events: none;
        transition: all .18s ease;
        z-index: 60;
    }
    .toast.show { opacity: 1; transform: translateY(0); }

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
        .person-cell { justify-content: flex-end; min-width: 0; text-align: right; }
        .note-trunc { max-width: none; }
    }
</style>
@endpush

@section('content')
    @php
        $tz = config('checkin.display_timezone');
        $namedPct = $stats['totalDevices'] > 0 ? round(($stats['namedInMeraki'] / $stats['totalDevices']) * 100) : 0;
    @endphp

    {{-- Top Header --}}
    <header class="adm-header">
        <div class="adm-brand">
            <div class="adm-logo">
                <img src="{{ asset('images/cbvh-logo.png') }}" alt="CBVH">
            </div>
            <div>
                <h1 class="adm-title">CBVH Device Check-in</h1>
                <p class="adm-subtitle">Office Wi-Fi Asset Directory &amp; Meraki Sync Console</p>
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
                <button type="submit" class="a-btn a-btn-ghost">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                    Sync now
                </button>
            </form>
            <a class="a-btn a-btn-primary" href="{{ route('admin.export') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export CSV
            </a>
            @if ($stats['totalDevices'] > 0 || $stats['totalPeople'] > 0)
            <form method="POST" action="{{ route('admin.clear-all') }}" style="margin:0" onsubmit="return confirm('Clear ALL {{ $stats['totalPeople'] }} people and {{ $stats['totalDevices'] }} devices? Admin logins and Meraki cache will be kept.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="a-btn a-btn-danger">Clear all</button>
            </form>
            @endif
            <form method="POST" action="{{ route('admin.logout') }}" style="margin:0">
                @csrf
                <button type="submit" class="a-btn a-btn-ghost" title="Sign out ({{ auth()->user()?->email }})">Sign out</button>
            </form>
        </div>
    </header>

    <nav class="adm-nav" aria-label="Admin sections">
        <a href="{{ route('admin') }}" class="adm-nav-tab active">Registered Devices</a>
        <a href="{{ route('admin.guest') }}" class="adm-nav-tab">Guest Wi-Fi Monitor</a>
        <a href="{{ route('admin.guest', ['filter' => 'suspect']) }}" class="adm-nav-tab">
            Suspected Staff
            @if (($suspectCount ?? 0) > 0)
                <span class="pill pill-err" style="margin-left:4px;padding:1px 7px">{{ $suspectCount }}</span>
            @endif
        </a>
        <a href="{{ route('admin.guest.report') }}" class="adm-nav-tab">Weekly Report</a>
    </nav>

    {{-- Alerts --}}
    @if (session('status'))
        <div class="adm-alert adm-alert-ok">
            <span>{{ session('status') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="adm-alert adm-alert-err">
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if ($errors->any())
        <div class="adm-alert adm-alert-err">
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- KPI Cards --}}
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Registered Devices</span>
                <span class="pill pill-info">{{ number_format($stats['totalPeople']) }} people</span>
            </div>
            <div class="kpi-value">{{ number_format($stats['totalDevices']) }}</div>
            <div class="kpi-sub">Total tracked office devices</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Named in Meraki</span>
                <span class="pill pill-ok">{{ $namedPct }}%</span>
            </div>
            <div class="kpi-value">{{ number_format($stats['namedInMeraki']) }}</div>
            <div class="kpi-bar"><span style="width: {{ $namedPct }}%"></span></div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">MAC Pending</span>
                @if ($stats['pendingMacs'] > 0)
                    <span class="pill pill-warn">Retrying</span>
                @else
                    <span class="pill pill-ok">All clear</span>
                @endif
            </div>
            <div class="kpi-value">{{ number_format($stats['pendingMacs']) }}</div>
            <div class="kpi-sub">Waiting on Wi-Fi controller report</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Meraki Cache</span>
                @if ($autoSync)
                    <span class="pill pill-ok"><span class="pill-dot"></span>Auto (1m)</span>
                @else
                    <span class="pill pill-warn"><span class="pill-dot"></span>Manual</span>
                @endif
            </div>
            <div class="kpi-value">{{ number_format($cachedClientsCount) }}</div>
            <div class="kpi-sub">
                <span>
                    @if ($lastSyncedAt)
                        Synced {{ $lastSyncedAt->timezone($tz)->format('H:i:s') }} ({{ $lastSyncedAt->diffForHumans() }})
                    @else
                        Never synced yet
                    @endif
                </span>
            </div>
        </div>
    </section>

    {{-- Main Table Panel --}}
    <section class="panel">
        <form method="GET" action="{{ route('admin') }}" class="toolbar" id="filter-form">
            <input type="hidden" name="status" value="{{ $status }}">

            <div class="search-box">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input class="search-input" type="search" name="q" value="{{ $q }}" placeholder="Search name, @username, dept, MAC, IP, SSID or AP…">
                <button type="submit" class="a-btn a-btn-primary a-btn-sm">Search</button>
                @if ($q !== '')
                    <a href="{{ route('admin', ['status' => $status, 'per_page' => $perPage]) }}" class="a-btn a-btn-ghost a-btn-sm">Clear</a>
                @endif
            </div>

            <div class="filter-group">
                <a class="filter-tab {{ $status === 'all' ? 'active' : '' }}" href="{{ route('admin', ['q' => $q, 'status' => 'all', 'per_page' => $perPage]) }}">
                    All <span class="filter-count">({{ $stats['totalDevices'] }})</span>
                </a>
                <a class="filter-tab {{ $status === 'named' ? 'active' : '' }}" href="{{ route('admin', ['q' => $q, 'status' => 'named', 'per_page' => $perPage]) }}">
                    Named <span class="filter-count">({{ $stats['namedInMeraki'] }})</span>
                </a>
                <a class="filter-tab {{ $status === 'pending' ? 'active' : '' }}" href="{{ route('admin', ['q' => $q, 'status' => 'pending', 'per_page' => $perPage]) }}">
                    Pending MAC <span class="filter-count">({{ $stats['pendingMacs'] }})</span>
                </a>
                <a class="filter-tab {{ $status === 'attention' ? 'active' : '' }}" href="{{ route('admin', ['q' => $q, 'status' => 'attention', 'per_page' => $perPage]) }}">
                    Attention <span class="filter-count">({{ $stats['attentionCount'] }})</span>
                </a>

                <select name="per_page" class="per-page-select" onchange="document.getElementById('filter-form').submit()" aria-label="Rows per page">
                    @foreach ([15, 25, 50, 100] as $n)
                        <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }} / page</option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Staff Member</th>
                        <th>Telegram</th>
                        <th>Device</th>
                        <th>MAC Address</th>
                        <th>Last IP</th>
                        <th>Wi-Fi / AP</th>
                        <th>Meraki Status</th>
                        <th>Last Seen</th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($devices as $d)
                    @php
                        $p = $d->person;
                        $realName = $p?->real_name ?? 'Unknown';
                        $initials = collect(preg_split('/\s+/', trim($realName)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                        $tgName = trim(($p?->telegram_first_name ?? '').' '.($p?->telegram_last_name ?? ''));
                        $note = $d->naming_note ?? '';
                    @endphp
                    <tr>
                        <td data-label="Staff Member">
                            <div class="person-cell">
                                <div class="avatar">{{ $initials ?: '?' }}</div>
                                <div>
                                    <div class="person-name">{{ $realName }}</div>
                                    <div class="sub-line">{{ $p?->department ?: 'No department' }}</div>
                                </div>
                            </div>
                        </td>
                        <td data-label="Telegram">
                            <div style="font-weight:600">{{ $p?->telegram_username ? '@'.$p->telegram_username : '—' }}</div>
                            @if ($tgName !== '')
                                <div class="sub-line">{{ $tgName }}</div>
                            @endif
                        </td>
                        <td data-label="Device">
                            <div style="font-weight:600">{{ $d->label ?? 'Device' }}</div>
                            <div class="sub-line">{{ trim(($d->manufacturer ?? '').' '.($d->os ?? '')) ?: ($d->platform ?? '—') }}</div>
                        </td>
                        <td data-label="MAC Address">
                            @if ($d->mac)
                                <button type="button" class="mac-chip" data-copy="{{ $d->mac }}" title="Click to copy MAC">
                                    {{ $d->mac }}
                                </button>
                            @else
                                <span class="pill pill-warn"><span class="pill-dot"></span>MAC pending</span>
                            @endif
                        </td>
                        <td data-label="Last IP" class="mono" style="font-size:.82rem">{{ $d->last_ip }}</td>
                        <td data-label="Wi-Fi / AP">
                            @if ($d->ssid)
                                <span class="pill pill-slate">{{ $d->ssid }}</span>
                            @else
                                <span class="sub-line">—</span>
                            @endif
                            @if ($d->ap_name)
                                <div class="sub-line">{{ $d->ap_name }}</div>
                            @endif
                        </td>
                        <td data-label="Meraki Status">
                            @if ($d->named_in_controller_at)
                                <span class="pill pill-ok"><span class="pill-dot"></span>Named</span>
                            @elseif (! $d->mac)
                                <span class="pill pill-warn">Waiting MAC</span>
                            @elseif ($note === 'queued')
                                <span class="pill pill-info"><span class="pill-dot"></span>Queued</span>
                            @elseif (str_starts_with($note, 'skipped'))
                                <span class="pill pill-slate">Skipped</span>
                                <div class="note-trunc" title="{{ $note }}">{{ $note }}</div>
                            @elseif (str_starts_with($note, 'failed'))
                                <span class="pill pill-err">Failed</span>
                                <div class="note-trunc" title="{{ $note }}">{{ $note }}</div>
                            @else
                                <span class="sub-line">{{ $note ?: '—' }}</span>
                            @endif
                        </td>
                        <td data-label="Last Seen" style="white-space:nowrap">
                            @if ($d->last_seen_at)
                                <div style="font-weight:500">{{ $d->last_seen_at->timezone($tz)->format('Y-m-d H:i') }}</div>
                                <div class="sub-line">{{ $d->last_seen_at->diffForHumans() }}</div>
                            @else
                                <span class="sub-line">—</span>
                            @endif
                        </td>
                        <td data-label="Actions" style="text-align:right;white-space:nowrap">
                            <button
                                type="button"
                                class="a-btn a-btn-ghost a-btn-sm btn-edit-row"
                                data-update-url="{{ route('admin.devices.update', $d) }}"
                                data-delete-url="{{ route('admin.devices.destroy', $d) }}"
                                data-reset-url="{{ $p ? route('admin.people.reset', $p) : '' }}"
                                data-device-count="{{ $p?->devices()->count() ?? 0 }}"
                                data-real-name="{{ $p?->real_name ?? '' }}"
                                data-department="{{ $p?->department ?? '' }}"
                                data-username="{{ $p?->telegram_username ?? '' }}"
                                data-tg-name="{{ $tgName }}"
                                data-label="{{ $d->label ?? '' }}"
                                data-mac="{{ $d->mac ?? 'pending' }}"
                                data-ip="{{ $d->last_ip }}"
                                data-can-resync="{{ $d->mac && $d->lookup_source ? '1' : '0' }}"
                            >
                                Edit
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align:center;padding:42px 16px;color:var(--adm-muted)">
                            No devices match your current filter.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @include('partials.pager', ['paginator' => $devices, 'label' => 'devices'])
    </section>

    {{-- Edit Modal --}}
    <div class="modal-backdrop" id="edit-modal" aria-hidden="true">
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="modal-title">
            <div class="modal-head">
                <h2 id="modal-title">Edit user &amp; device</h2>
                <button type="button" class="modal-close" id="modal-close" aria-label="Close">&times;</button>
            </div>
            <form method="POST" id="edit-form">
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <div class="modal-meta">
                        <span><strong>MAC:</strong> <span class="mono" id="m-mac"></span></span>
                        <span>·</span>
                        <span><strong>IP:</strong> <span class="mono" id="m-ip"></span></span>
                        <span id="m-tg-wrap">· <strong>TG Name:</strong> <span id="m-tg-name"></span></span>
                    </div>

                    <div class="field">
                        <label for="m-real-name">True Name</label>
                        <input type="text" id="m-real-name" name="real_name" maxlength="100" required>
                    </div>

                    <div class="field">
                        <label for="m-department">Department</label>
                        <input type="text" id="m-department" name="department" maxlength="100" placeholder="e.g. IT, Finance, Sales">
                    </div>

                    <div class="field">
                        <label for="m-username">Telegram Username</label>
                        <input type="text" id="m-username" name="telegram_username" maxlength="100" placeholder="without @">
                        <div class="field-hint">Updating name, department, or username applies to all devices owned by this person.</div>
                    </div>

                    <div class="field">
                        <label for="m-label">Device Label</label>
                        <input type="text" id="m-label" name="label" maxlength="100" placeholder="e.g. iPhone, Windows PC, Boss iPad">
                    </div>

                    <label class="check-row" id="m-resync-wrap">
                        <input type="checkbox" name="resync_meraki" value="1" id="m-resync" checked>
                        <span>Re-sync updated name to Meraki Dashboard</span>
                    </label>
                </div>
                <div class="modal-foot">
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                        <button type="button" class="a-btn a-btn-danger a-btn-sm" id="btn-delete-device">Remove device</button>
                        <button type="button" class="a-btn a-btn-danger a-btn-sm" id="btn-reset-person" title="Clears this Telegram user and all their devices so they register from scratch">Reset user</button>
                    </div>
                    <div style="display:flex;gap:8px">
                        <button type="button" class="a-btn a-btn-ghost" id="modal-cancel">Cancel</button>
                        <button type="submit" class="a-btn a-btn-primary">Save changes</button>
                    </div>
                </div>
            </form>
            <form method="POST" id="delete-form" style="display:none">
                @csrf
                @method('DELETE')
            </form>
            <form method="POST" id="reset-form" style="display:none">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>

    <div class="toast" id="toast">Copied to clipboard</div>
@endsection

@push('scripts')
<script>
(() => {
    const modal = document.getElementById('edit-modal');
    const editForm = document.getElementById('edit-form');
    const deleteForm = document.getElementById('delete-form');
    const resetForm = document.getElementById('reset-form');
    const toast = document.getElementById('toast');
    let toastTimer = null;

    function showToast(msg) {
        toast.textContent = msg;
        toast.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.remove('show'), 1800);
    }

    function openModal(btn) {
        editForm.action = btn.dataset.updateUrl;
        deleteForm.action = btn.dataset.deleteUrl;
        resetForm.action = btn.dataset.resetUrl || '';
        const resetBtn = document.getElementById('btn-reset-person');
        resetBtn.style.display = btn.dataset.resetUrl ? 'inline-flex' : 'none';
        resetBtn.dataset.realName = btn.dataset.realName || 'this user';
        resetBtn.dataset.deviceCount = btn.dataset.deviceCount || '0';
        document.getElementById('m-real-name').value = btn.dataset.realName || '';
        document.getElementById('m-department').value = btn.dataset.department || '';
        document.getElementById('m-username').value = btn.dataset.username || '';
        document.getElementById('m-label').value = btn.dataset.label || '';
        document.getElementById('m-mac').textContent = btn.dataset.mac || 'pending';
        document.getElementById('m-ip').textContent = btn.dataset.ip || '-';

        const tgName = btn.dataset.tgName || '';
        document.getElementById('m-tg-name').textContent = tgName;
        document.getElementById('m-tg-wrap').style.display = tgName ? 'inline' : 'none';

        const canResync = btn.dataset.canResync === '1';
        document.getElementById('m-resync-wrap').style.display = canResync ? 'flex' : 'none';
        document.getElementById('m-resync').checked = canResync;

        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.getElementById('m-real-name').focus();
    }

    function closeModal() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
    }

    document.querySelectorAll('.btn-edit-row').forEach((btn) => {
        btn.addEventListener('click', () => openModal(btn));
    });

    document.getElementById('modal-close').addEventListener('click', closeModal);
    document.getElementById('modal-cancel').addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });

    document.getElementById('btn-delete-device').addEventListener('click', () => {
        const mac = document.getElementById('m-mac').textContent;
        if (confirm(`Remove only this device (${mac})? The user stays registered.`)) {
            deleteForm.submit();
        }
    });

    document.getElementById('btn-reset-person').addEventListener('click', (e) => {
        const name = e.currentTarget.dataset.realName;
        const count = e.currentTarget.dataset.deviceCount;
        if (confirm(`Reset ${name} to first-time login? This removes ALL ${count} device(s) under their Telegram account.`)) {
            resetForm.submit();
        }
    });

    document.querySelectorAll('.mac-chip[data-copy]').forEach((chip) => {
        chip.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(chip.dataset.copy);
                showToast('Copied MAC: ' + chip.dataset.copy);
            } catch {
                showToast(chip.dataset.copy);
            }
        });
    });
})();
</script>
@endpush
