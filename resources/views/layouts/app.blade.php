<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>@yield('title', 'CBVH Device Check-in')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/cbvh-logo.png') }}">
    <style>
        :root {
            --bg: var(--tg-theme-bg-color, #ffffff);
            --text: var(--tg-theme-text-color, #1f2328);
            --hint: var(--tg-theme-hint-color, #6b7280);
            --card: var(--tg-theme-secondary-bg-color, #f3f4f6);
            --btn: var(--tg-theme-button-color, #2563eb);
            --btn-text: var(--tg-theme-button-text-color, #ffffff);
            --ok: #16a34a; --warn: #d97706; --err: #dc2626;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", "Noto Sans Khmer", sans-serif; background: var(--bg); color: var(--text); }
        .wrap { max-width: 560px; margin: 0 auto; padding: 20px 16px 40px; }
        .wide { max-width: 1200px; }
        h1 { font-size: 1.35rem; margin: 0 0 4px; }
        .hint { color: var(--hint); font-size: .9rem; }
        .card { background: var(--card); border-radius: 12px; padding: 16px; margin: 14px 0; }
        label { display: block; font-size: .9rem; margin: 12px 0 4px; }
        input { width: 100%; padding: 12px; font-size: 1rem; border: 1px solid #d1d5db; border-radius: 10px; background: var(--bg); color: var(--text); }
        button, .btn { display: block; width: 100%; padding: 14px; margin-top: 14px; font-size: 1rem; font-weight: 600; border: 0; border-radius: 10px; background: var(--btn); color: var(--btn-text); cursor: pointer; text-align: center; text-decoration: none; }
        button.secondary { background: transparent; color: var(--btn); border: 1px solid var(--btn); }
        button:disabled { opacity: .6; }
        .ok { color: var(--ok); } .warn { color: var(--warn); } .err { color: var(--err); }
        .device { display: flex; justify-content: space-between; gap: 8px; padding: 10px 0; border-top: 1px solid rgba(128,128,128,.2); font-size: .92rem; }
        .device:first-child { border-top: 0; }
        .mono { font-family: ui-monospace, Consolas, monospace; }
        .code { font-size: 2.2rem; letter-spacing: .3em; text-align: center; font-weight: 700; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; font-size: .88rem; }
        th, td { text-align: left; padding: 8px 6px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        th { background: var(--card); position: sticky; top: 0; }
        .hidden { display: none; }
    </style>
    @stack('head')
</head>
<body>
    <div class="wrap @yield('wrap-class')">
        @yield('content')
    </div>
    @stack('scripts')
</body>
</html>
