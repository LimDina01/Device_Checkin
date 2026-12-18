@extends('layouts.app')
@section('wrap-class', 'mini-wrap')
@push('head')
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <style>
        html, body {
            overscroll-behavior-y: none;
            -webkit-tap-highlight-color: transparent;
        }
        :root {
            --safe-top: 16px;
            --safe-bottom: 28px;
        }
        .wrap.mini-wrap {
            max-width: 520px;
            padding: calc(12px + var(--safe-top)) 16px calc(24px + var(--safe-bottom));
        }
        .mini-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }
        .mini-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }
        .lang-switch {
            display: inline-flex;
            background: var(--card);
            border: 1px solid rgba(128, 128, 128, .2);
            border-radius: 10px;
            padding: 3px;
            gap: 2px;
            flex-shrink: 0;
        }
        .lang-btn {
            width: auto;
            margin: 0;
            padding: 6px 10px;
            font-size: .78rem;
            font-weight: 600;
            border-radius: 7px;
            background: transparent;
            color: var(--hint);
            border: 0;
            cursor: pointer;
            line-height: 1.2;
        }
        .lang-btn.active {
            background: var(--btn);
            color: var(--btn-text);
        }
        .mini-badge {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #ffffff;
            border: 1px solid rgba(128, 128, 128, .2);
            padding: 4px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }
        .mini-badge img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .mini-head h1 {
            font-size: 1.25rem;
            font-weight: 700;
            margin: 0;
            letter-spacing: -.01em;
        }
        .mini-head .hint {
            margin: 2px 0 0;
            font-size: .84rem;
            line-height: 1.35;
        }
        .card {
            border-radius: 14px;
            padding: 16px;
            margin: 12px 0;
            border: 1px solid rgba(128, 128, 128, .14);
        }
        .card-title {
            font-size: .82rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--hint);
            margin-bottom: 6px;
        }
        .hello-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }
        .hello-name {
            font-size: 1.08rem;
            font-weight: 700;
        }
        .tg-box {
            margin: 10px 0 4px;
            padding: 10px 12px;
            border-radius: 10px;
            background: var(--bg);
            border: 1px solid rgba(128, 128, 128, .18);
            font-size: .88rem;
        }
        .device {
            padding: 12px 0;
            align-items: center;
        }
        .device-mac {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 7px;
            background: var(--bg);
            border: 1px solid rgba(128, 128, 128, .18);
            font-size: .82rem;
        }
        input[readonly] {
            opacity: .75;
            cursor: not-allowed;
        }
        #result {
            margin: 12px 0 0;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: .88rem;
            line-height: 1.4;
            background: var(--bg);
        }
    </style>
@endpush
@section('content')
    <div class="mini-head">
        <div class="mini-brand">
            <div class="mini-badge">
                <img src="{{ asset('images/cbvh-logo.png') }}" alt="CBVH">
            </div>
            <div>
                <h1 id="t-title">CBVH Device Check-in</h1>
                <p class="hint" id="t-subtitle">Registers this phone or computer as yours on the office Wi-Fi.</p>
            </div>
        </div>
        <div class="lang-switch" role="group" aria-label="Language">
            <button type="button" class="lang-btn" id="lang-en" data-lang="en">EN</button>
            <button type="button" class="lang-btn" id="lang-km" data-lang="km">ខ្មែរ</button>
        </div>
    </div>

    <div id="loading" class="card">Loading…</div>

    <div id="error" class="card hidden"><p class="err" id="error-text" style="margin:0"></p></div>

    {{-- First time: Telegram name auto-saved; ask for true name and optional department --}}
    <div id="register" class="card hidden">
        <strong id="t-reg-title">First time? Tell us who you are.</strong>
        <label for="tg_display_name" id="t-lbl-tg">Telegram name</label>
        <input id="tg_display_name" readonly>
        <label for="real_name" id="t-lbl-name">True name</label>
        <input id="real_name" maxlength="100" autocomplete="name" placeholder="e.g. Sok Dara" required>
        <label for="department" id="t-lbl-dept">Department (optional)</label>
        <input id="department" maxlength="100" placeholder="e.g. IT">
        <button id="btn-register">Save and register this device</button>
    </div>

    {{-- Registered: one tap per device --}}
    <div id="home" class="hidden">
        <div class="card">
            <div class="hello-row">
                <div><span id="t-hello">Hello,</span> <span class="hello-name" id="me-name"></span></div>
                <span class="hint" id="me-dept"></span>
            </div>
            <button id="btn-checkin">Register this device</button>
            <p id="result" class="hidden"></p>
        </div>

        <div class="card">
            <div class="card-title" id="t-my-devices">My devices</div>
            <div id="devices"></div>
        </div>

        @if (config('checkin.allow_pairing_code'))
        <div class="card">
            <strong id="t-pair-title">Device without Telegram?</strong>
            <p class="hint" id="t-pair-hint">For a laptop or tablet without Telegram: get a code here, then on that device open <span class="mono" id="pair-url"></span> and type the code.</p>
            <button class="secondary" id="btn-code">Get a code</button>
            <div id="code-box" class="hidden">
                <div class="code mono" id="code"></div>
                <p class="hint" style="text-align:center"><span id="t-code-valid">Valid for</span> <span id="code-min"></span> <span id="t-code-min">minutes, one device only.</span></p>
            </div>
        </div>
        @endif

        @if (config('checkin.allow_profile_edit'))
        <button class="secondary" id="btn-edit">Change my name / department</button>
        @endif
    </div>
@endsection
@push('scripts')
<script>
(() => {
    const tg = window.Telegram?.WebApp;
    const $ = (id) => document.getElementById(id);
    const show = (id, on = true) => $(id).classList.toggle('hidden', !on);
    let state = null;
    let lastDevice = null;

    const I18N = {
        en: {
            title: 'CBVH Device Check-in',
            subtitle: 'Registers this phone or computer as yours on the office Wi-Fi.',
            loading: 'Loading…',
            regTitle: 'First time? Tell us who you are.',
            lblTg: 'Telegram name',
            lblName: 'True name',
            phName: 'e.g. Sok Dara',
            lblDept: 'Department (optional)',
            phDept: 'e.g. IT',
            btnRegister: 'Save and register this device',
            btnSave: 'Save',
            hello: 'Hello,',
            btnCheckin: 'Register this device',
            myDevices: 'My devices',
            noDevices: 'No devices yet.',
            macPending: 'MAC pending',
            pairTitle: 'Device without Telegram?',
            getCode: 'Get a code',
            codeValid: 'Valid for',
            codeMin: 'minutes, one device only.',
            btnEdit: 'Change my name / department',
            openFromTg: 'Please open this page from the CBVH Check-in bot in Telegram. To add a computer without Telegram, use the code page: ',
            doneMac: (label, mac) => `Done. This ${label} (${mac}) is saved as yours.`,
            donePending: (ip) => `Saved with IP ${ip}. The Wi-Fi system hasn't reported the MAC yet; it will be filled in automatically within a few minutes.`,
        },
        km: {
            title: 'ការចុះឈ្មោះឧបករណ៍ CBVH',
            subtitle: 'ចុះឈ្មោះទូរស័ព្ទ ឬកុំព្យូទ័រនេះជារបស់អ្នកនៅលើ Wi-Fi ការិយាល័យ។',
            loading: 'កំពុងផ្ទុក…',
            regTitle: 'ប្រើលើកដំបូង? សូមបញ្ចូលព័ត៌មានរបស់អ្នក។',
            lblTg: 'ឈ្មោះ Telegram',
            lblName: 'ឈ្មោះពិត (នៅកន្លែងធ្វើការ)',
            phName: 'ឧ. សុខ តារា',
            lblDept: 'ផ្នែក (ស្រេចចិត្ត)',
            phDept: 'ឧ. IT',
            btnRegister: 'រក្សាទុក និងចុះឈ្មោះឧបករណ៍នេះ',
            btnSave: 'រក្សាទុក',
            hello: 'សួស្តី,',
            btnCheckin: 'ចុះឈ្មោះឧបករណ៍នេះ',
            myDevices: 'ឧបករណ៍របស់ខ្ញុំ',
            noDevices: 'មិនទាន់មានឧបករណ៍នៅឡើយទេ។',
            macPending: 'កំពុងរង់ចាំ MAC',
            pairTitle: 'ឧបករណ៍គ្មាន Telegram?',
            getCode: 'យកលេខកូដ',
            codeValid: 'មានសុពលភាព',
            codeMin: 'នាទី សម្រាប់ឧបករណ៍មួយប៉ុណ្ណោះ។',
            btnEdit: 'កែឈ្មោះ / ផ្នែករបស់ខ្ញុំ',
            openFromTg: 'សូមបើកទំព័រនេះពីបូត CBVH Check-in ក្នុង Telegram។ សម្រាប់កុំព្យូទ័រគ្មាន Telegram សូមប្រើទំព័រកូដ៖ ',
            doneMac: (label, mac) => `រួចរាល់! ${label} (${mac}) ត្រូវបានរក្សាទុកជារបស់អ្នក។`,
            donePending: (ip) => `បានរក្សាទុកជាមួយ IP ${ip}។ ប្រព័ន្ធ Wi-Fi មិនទាន់រាយការណ៍ MAC នៅឡើយទេ វានឹងត្រូវបំពេញដោយស្វ័យប្រវត្តិក្នុងរយៈពេលប៉ុន្មាននាទីទៀត។`,
        },
    };

    let lang = localStorage.getItem('cbvh_lang') === 'km' ? 'km' : 'en';
    const t = (key) => I18N[lang][key];

    function applyLang() {
        document.documentElement.lang = lang;
        $('lang-en').classList.toggle('active', lang === 'en');
        $('lang-km').classList.toggle('active', lang === 'km');
        $('t-title').textContent = t('title');
        $('t-subtitle').textContent = t('subtitle');
        $('loading').textContent = t('loading');
        $('t-reg-title').textContent = t('regTitle');
        $('t-lbl-tg').textContent = t('lblTg');
        $('t-lbl-name').textContent = t('lblName');
        $('real_name').placeholder = t('phName');
        $('t-lbl-dept').textContent = t('lblDept');
        $('department').placeholder = t('phDept');
        $('btn-register').textContent = state ? t('btnSave') : t('btnRegister');
        $('t-hello').textContent = t('hello');
        $('btn-checkin').textContent = t('btnCheckin');
        $('t-my-devices').textContent = t('myDevices');
        if ($('t-pair-title')) $('t-pair-title').textContent = t('pairTitle');
        if ($('btn-code')) $('btn-code').textContent = t('getCode');
        if ($('t-code-valid')) $('t-code-valid').textContent = t('codeValid');
        if ($('t-code-min')) $('t-code-min').textContent = t('codeMin');
        if ($('btn-edit')) $('btn-edit').textContent = t('btnEdit');
        if (state) renderHome(state);
        if (lastDevice) showResult(lastDevice, true);
    }

    $('lang-en').onclick = () => { lang = 'en'; localStorage.setItem('cbvh_lang', 'en'); applyLang(); };
    $('lang-km').onclick = () => { lang = 'km'; localStorage.setItem('cbvh_lang', 'km'); applyLang(); };
    applyLang();

    function applySafeArea() {
        if (!tg) return;
        const safeTop = Number(tg.safeAreaInset?.top || 0);
        const contentTop = Number(tg.contentSafeAreaInset?.top || 0);
        const safeBottom = Number(tg.safeAreaInset?.bottom || 0);
        const isMobile = tg.platform === 'ios' || tg.platform === 'android';
        let top = safeTop + contentTop;
        if (isMobile || tg.isFullscreen) {
            top = Math.max(top, 104);
        }
        document.documentElement.style.setProperty('--safe-top', Math.max(12, top) + 'px');
        document.documentElement.style.setProperty('--safe-bottom', Math.max(24, safeBottom) + 'px');
    }

    if (tg) {
        tg.ready();
        tg.expand();
        try { tg.disableVerticalSwipes?.(); } catch {}
        try { tg.requestFullscreen?.(); } catch {}
        applySafeArea();
        tg.onEvent?.('safeAreaChanged', applySafeArea);
        tg.onEvent?.('contentSafeAreaChanged', applySafeArea);
        tg.onEvent?.('fullscreenChanged', applySafeArea);
    }

    if (!tg || !tg.initData) {
        show('loading', false);
        return fail(t('openFromTg') + location.origin + '/pair');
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
        $('me-dept').textContent = person.department || '';
        if ($('pair-url')) $('pair-url').textContent = location.origin + '/pair';
        $('devices').innerHTML = person.devices.length ? person.devices.map(d => `
            <div class="device">
                <div>
                    <strong>${esc(d.label)}</strong>
                    <div class="hint">${d.ssid ? esc(d.ssid) + ' · ' : ''}${d.last_seen ? new Date(d.last_seen).toLocaleString() : ''}</div>
                </div>
                <div style="text-align:right">
                    <span class="mono device-mac">${d.mac ? esc(d.mac) : `<span class="warn">${esc(t('macPending'))}</span>`}</span>
                    <div class="hint mono" style="margin-top:3px;font-size:.78rem">${esc(d.ip)}</div>
                </div>
            </div>`).join('') : `<p class="hint">${esc(t('noDevices'))}</p>`;
        show('register', false); show('home');
    }

    function showResult(device, silent = false) {
        lastDevice = device;
        const r = $('result');
        r.className = device.mac ? 'ok' : 'warn';
        r.textContent = device.mac ? t('doneMac')(device.label, device.mac) : t('donePending')(device.ip);
        show('result');
        if (!silent) tg.HapticFeedback?.notificationOccurred(device.mac ? 'success' : 'warning');
    }

    async function busy(btn, fn) {
        btn.disabled = true; show('error', false);
        try { await fn(); } catch (e) { fail(e.message); } finally { btn.disabled = false; }
    }

    $('btn-register').onclick = (e) => busy(e.target, async () => {
        const data = await api('register', {
            real_name: $('real_name').value,
            department: $('department').value,
        });
        state = data.person; renderHome(state); showResult(data.device);
    });

    $('btn-checkin').onclick = (e) => busy(e.target, async () => {
        const data = await api('checkin');
        state = data.person; renderHome(state); showResult(data.device);
    });

    if ($('btn-code')) {
        $('btn-code').onclick = (e) => busy(e.target, async () => {
            const data = await api('pairing-code');
            $('code').textContent = data.code; $('code-min').textContent = data.minutes; show('code-box');
        });
    }

    if ($('btn-edit')) {
        $('btn-edit').onclick = () => {
            $('real_name').value = state?.real_name || ''; $('department').value = state?.department || '';
            $('btn-register').textContent = 'Save'; show('home', false); show('register');
        };
    }

    api('session').then((data) => {
        show('loading', false);
        const t = data.telegram || {};
        const fullName = [t.first_name, t.last_name].filter(Boolean).join(' ');
        const handle = t.username ? '@' + t.username : '';
        $('tg_display_name').value = [fullName, handle ? `(${handle})` : ''].filter(Boolean).join(' ') || '-';
        if (data.registered) { state = data.person; renderHome(state); }
        else {
            show('register');
        }
    }).catch((e) => { show('loading', false); fail(e.message); });
})();
</script>
@endpush
