@extends('layouts.app')
@section('title', 'Admin Sign In — CBVH Device Check-in')
@section('wrap-class', 'login-shell')

@push('head')
<style>
    body {
        background: radial-gradient(circle at top, #fdf8f5 0%, #f1f5f9 65%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .wrap.login-shell {
        width: 100%;
        max-width: 420px;
        padding: 24px 16px;
    }
    .login-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 28px 26px 26px;
        box-shadow: 0 12px 32px rgba(15, 23, 42, .08);
    }
    .login-logo {
        display: block;
        width: 150px;
        height: auto;
        margin: 0 auto 10px;
    }
    .login-title {
        text-align: center;
        font-size: 1.2rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .login-sub {
        text-align: center;
        font-size: .86rem;
        color: #64748b;
        margin: 4px 0 20px;
    }
    .login-err {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
        border-radius: 10px;
        padding: 10px 12px;
        font-size: .86rem;
        margin-bottom: 14px;
    }
    .login-note {
        background: #fffbeb;
        color: #92400e;
        border: 1px solid #fde68a;
        border-radius: 10px;
        padding: 10px 12px;
        font-size: .82rem;
        margin-bottom: 14px;
        line-height: 1.4;
    }
    .login-card label {
        font-size: .84rem;
        font-weight: 600;
        color: #334155;
        margin: 12px 0 5px;
    }
    .login-card input[type="email"],
    .login-card input[type="password"] {
        width: 100%;
        padding: 11px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        font-size: .95rem;
        background: #fff;
        color: #0f172a;
    }
    .login-card input:focus {
        outline: none;
        border-color: #9c6449;
        box-shadow: 0 0 0 3px rgba(156, 100, 73, .16);
    }
    .remember-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 12px;
        font-size: .85rem;
        color: #475569;
        cursor: pointer;
    }
    .remember-row input {
        width: 16px;
        height: 16px;
        margin: 0;
        accent-color: #9c6449;
    }
    .login-btn {
        background: linear-gradient(135deg, #9c6449 0%, #7c4d37 100%);
        color: #fff;
        margin-top: 18px;
        padding: 12px;
        border-radius: 10px;
        font-size: .95rem;
        font-weight: 600;
        border: 0;
        width: 100%;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(156, 100, 73, .28);
    }
    .login-btn:hover { opacity: .94; }
</style>
@endpush

@section('content')
    <div class="login-card">
        <img class="login-logo" src="{{ asset('images/cbvh-logo.png') }}" alt="CBVH — Cheang Bak Van Hong Jewelry">
        <h1 class="login-title">Wi-Fi Admin Console</h1>
        <p class="login-sub">Sign in to manage registered office devices</p>

        @if (! $hasUsers)
            <div class="login-note">
                No admin account exists yet. Create one on the server:<br>
                <span class="mono">php artisan admin:user admin@cbvh66.com</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="login-err">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.post') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="admin@cbvh66.com">

            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">

            <label class="remember-row">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Keep me signed in</span>
            </label>

            <button type="submit" class="login-btn">Sign in</button>
        </form>
    </div>
@endsection
