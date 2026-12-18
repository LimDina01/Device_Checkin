@extends('layouts.app')
@push('head')
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
@endpush
@section('content')
    <h1>CBVH Device Check-in</h1>
    <p class="hint">Registers this phone or computer as yours on the office Wi-Fi.</p>

    <div id="loading" class="card">Loading…</div>

    <div id="error" class="card hidden"><p class="err" id="error-text"></p></div>

    {{-- First time: ask for real name --}}
    <div id="register" class="card hidden">
        <strong>First time? Tell us who you are.</strong>
        <label for="real_name">Your full name (as at work)</label>
        <input id="real_name" maxlength="100" autocomplete="name">
        <label for="department">Department (optional)</label>
        <input id="department" maxlength="100">
        <button id="btn-register">Save and register this device</button>
    </div>

    {{-- Registered: one tap per device --}}
    <div id="home" class="hidden">
        <div class="card">
            <div>Hello, <strong id="me-name"></strong> <span class="hint" id="me-dept"></span></div>
            <button id="btn-checkin">Register this device</button>
            <p id="result" class="hidden"></p>
        </div>

        <div class="card">
            <strong>My devices</strong>
            <div id="devices"></div>
        </div>

        <div class="card">
            <strong>Device without Telegram?</strong>
            <p class="hint">For a laptop or tablet without Telegram: get a code here, then on that device open <span class="mono" id="pair-url"></span> and type the code.</p>
            <button class="secondary" id="btn-code">Get a code</button>
            <div id="code-box" class="hidden">
                <div class="code mono" id="code"></div>
                <p class="hint" style="text-align:center">Valid for <span id="code-min"></span> minutes, one device only.</p>
            </div>
        </div>

        <button class="secondary" id="btn-edit">Change my name / department</button>
    </div>
@endsection
@push('scripts')
<script>
(() => {
    const tg = window.Telegram?.WebApp;
    const $ = (id) => document.getElementById(id);
    const show = (id, on = true) => $(id).classList.toggle('hidden', !on);
    let state = null;

    if (tg) { tg.ready(); tg.expand(); }

    if (!tg || !tg.initData) {
        show('loading', false);
        return fail('Please open this page from the CBVH Check-in bot in Telegram. To add a computer without Telegram, use the code page: ' + location.origin + '/pair');
    }

    async function api(path, body = {}) {
        const res = await fetch('/api/' + path, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ initData: tg.initData, platform: tg.platform, ...body }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Something went wrong (' + res.status + ').');
            throw new Error(msg);
        }
        return data;
    }

    function fail(msg) { $('error-text').textContent = msg; show('error'); }

    function esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

    function renderHome(person) {
        $('me-name').textContent = person.real_name;
        $('me-dept').textContent = person.department ? '· ' + person.department : '';
        $('pair-url').textContent = location.origin + '/pair';
        $('devices').innerHTML = person.devices.length ? person.devices.map(d => `
            <div class="device">
                <div><strong>${esc(d.label)}</strong><br><span class="hint">${d.ssid ? esc(d.ssid) + ' · ' : ''}${d.last_seen ? new Date(d.last_seen).toLocaleString() : ''}</span></div>
                <div style="text-align:right" class="mono">${d.mac ? esc(d.mac) : '<span class="warn">MAC pending</span>'}<br><span class="hint">${esc(d.ip)}</span></div>
            </div>`).join('') : '<p class="hint">No devices yet.</p>';
        show('register', false); show('home');
    }

    function showResult(device) {
        const r = $('result');
        r.className = device.mac ? 'ok' : 'warn';
        r.textContent = device.mac
            ? `Done. This ${device.label} (${device.mac}) is saved as yours.`
            : `Saved with IP ${device.ip}. The Wi-Fi system hasn't reported the MAC yet; it will be filled in automatically within a few minutes.`;
        show('result');
        tg.HapticFeedback?.notificationOccurred(device.mac ? 'success' : 'warning');
    }

    async function busy(btn, fn) {
        btn.disabled = true; show('error', false);
        try { await fn(); } catch (e) { fail(e.message); } finally { btn.disabled = false; }
    }

    $('btn-register').onclick = (e) => busy(e.target, async () => {
        const data = await api('register', { real_name: $('real_name').value, department: $('department').value });
        state = data.person; renderHome(state); showResult(data.device);
    });

    $('btn-checkin').onclick = (e) => busy(e.target, async () => {
        const data = await api('checkin');
        state = data.person; renderHome(state); showResult(data.device);
    });

    $('btn-code').onclick = (e) => busy(e.target, async () => {
        const data = await api('pairing-code');
        $('code').textContent = data.code; $('code-min').textContent = data.minutes; show('code-box');
    });

    $('btn-edit').onclick = () => {
        $('real_name').value = state?.real_name || ''; $('department').value = state?.department || '';
        $('btn-register').textContent = 'Save'; show('home', false); show('register');
    };

    api('session').then((data) => {
        show('loading', false);
        if (data.registered) { state = data.person; renderHome(state); }
        else {
            const t = data.telegram || {};
            $('real_name').value = [t.first_name, t.last_name].filter(Boolean).join(' ');
            show('register');
        }
    }).catch((e) => { show('loading', false); fail(e.message); });
})();
</script>
@endpush
