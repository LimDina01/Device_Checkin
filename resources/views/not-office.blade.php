@extends('layouts.app')
@section('content')
    <h1>Not on office Wi-Fi</h1>
    <div class="card">
        <p class="warn">Please connect to the office Wi-Fi and try again.</p>
        <p class="hint">Your address: <span class="mono">{{ $ip }}</span></p>
    </div>
@endsection
