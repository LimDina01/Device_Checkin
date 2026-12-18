@extends('layouts.app')
@section('title', 'Add a device - CBVH Device Check-in')
@section('content')
    <h1>Add this device</h1>
    @if (!empty($done))
        <div class="card">
            <p class="ok"><strong>Done.</strong> This {{ $device->label ?? 'device' }} is saved for {{ $person->real_name }}.</p>
            <p class="hint">
                IP <span class="mono">{{ $device->last_ip }}</span> ·
                MAC <span class="mono">{{ $device->mac ?? 'pending (filled in automatically within a few minutes)' }}</span>
            </p>
        </div>
    @else
        <p class="hint">For devices without Telegram. Open the CBVH Check-in bot on your phone, tap "Get a code", and type it here.</p>
        <form method="POST" action="{{ url('/pair') }}" class="card">
            @csrf
            <label for="code">Code</label>
            <input id="code" name="code" value="{{ old('code') }}" maxlength="12" autocomplete="off" autocapitalize="characters" class="mono" style="font-size:1.5rem;letter-spacing:.2em;text-transform:uppercase" required autofocus>
            @error('code') <p class="err">{{ $message }}</p> @enderror
            <button type="submit">Add this device</button>
        </form>
    @endif
@endsection
