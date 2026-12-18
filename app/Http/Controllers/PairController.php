<?php

namespace App\Http\Controllers;

use App\Models\PairingCode;
use App\Services\DeviceRegistrar;
use Illuminate\Http\Request;

/** Adds a device without Telegram, using a 6-character code made in the Mini App. */
class PairController extends Controller
{
    public function show()
    {
        return view('pair');
    }

    public function store(Request $request, DeviceRegistrar $registrar)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:12']]);
        $code = PairingCode::where('code', strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $data['code'])))->first();

        if (! $code || ! $code->isUsable()) {
            return back()->withInput()->withErrors(['code' => 'This code is wrong or has expired. Make a new one in the Telegram bot.']);
        }

        $code->update(['used_at' => now()]);
        $device = $registrar->record($code->person, $request->ip(), 'pairing', $request->userAgent(), 'pairing');

        return view('pair', ['done' => true, 'person' => $code->person, 'device' => $device]);
    }
}
