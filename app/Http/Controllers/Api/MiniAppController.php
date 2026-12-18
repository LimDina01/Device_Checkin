<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\PairingCode;
use App\Models\Person;
use App\Services\DeviceRegistrar;
use App\Support\TelegramInitData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MiniAppController extends Controller
{
    public function __construct(private DeviceRegistrar $registrar) {}

    /** Who am I, am I registered, which devices do I have. */
    public function session(Request $request): JsonResponse
    {
        $tgUser = $this->telegramUser($request);
        $person = Person::where('telegram_id', $tgUser['id'])->first();

        return response()->json([
            'registered' => (bool) $person,
            'telegram' => [
                'first_name' => $tgUser['first_name'] ?? null,
                'last_name' => $tgUser['last_name'] ?? null,
                'username' => $tgUser['username'] ?? null,
            ],
            'person' => $person ? $this->personPayload($person) : null,
            'ip' => $request->ip(),
        ]);
    }

    /** First time: save Telegram name (auto), true name, username, and department + this device. */
    public function register(Request $request): JsonResponse
    {
        $tgUser = $this->telegramUser($request);
        $existing = Person::where('telegram_id', $tgUser['id'])->first();
        if ($existing && ! config('checkin.allow_profile_edit')) {
            abort(403, 'Changing your name or department is disabled. Ask IT if you need an update.');
        }

        $data = $request->validate([
            'real_name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'platform' => ['nullable', 'string', 'max:30'],
        ]);

        $tgUsername = ltrim(trim((string) ($tgUser['username'] ?? '')), '@');
        $username = $tgUsername !== ''
            ? $tgUsername
            : ltrim(trim((string) ($data['username'] ?? '')), '@');
        if ($username === '') {
            throw ValidationException::withMessages([
                'username' => ['Please enter your username.'],
            ]);
        }

        $person = Person::updateOrCreate(
            ['telegram_id' => $tgUser['id']],
            [
                'telegram_username' => $username,
                'telegram_first_name' => $tgUser['first_name'] ?? null,
                'telegram_last_name' => $tgUser['last_name'] ?? null,
                'real_name' => trim($data['real_name']),
                'department' => isset($data['department']) ? trim($data['department']) ?: null : null,
            ],
        );

        $device = $this->registrar->record($person, $request->ip(), $data['platform'] ?? null, $request->userAgent(), 'telegram');

        return response()->json($this->result($person, $device));
    }

    /** Already registered: just add / refresh this device. */
    public function checkin(Request $request): JsonResponse
    {
        $tgUser = $this->telegramUser($request);
        $person = Person::where('telegram_id', $tgUser['id'])->first();
        if (! $person) {
            return response()->json(['error' => 'not_registered', 'message' => 'Please register your name first.'], 409);
        }

        $person->fill([
            'telegram_first_name' => $tgUser['first_name'] ?? $person->telegram_first_name,
            'telegram_last_name' => $tgUser['last_name'] ?? $person->telegram_last_name,
        ])->save();

        $platform = $request->validate(['platform' => ['nullable', 'string', 'max:30']])['platform'] ?? null;
        $device = $this->registrar->record($person, $request->ip(), $platform, $request->userAgent(), 'telegram');

        return response()->json($this->result($person, $device));
    }

    /** A short code for adding a device that has no Telegram (e.g. a laptop). */
    public function pairingCode(Request $request): JsonResponse
    {
        abort_unless(config('checkin.allow_pairing_code'), 403, 'Pairing codes are disabled.');

        $tgUser = $this->telegramUser($request);
        $person = Person::where('telegram_id', $tgUser['id'])->firstOrFail();

        $person->hasMany(PairingCode::class)->whereNull('used_at')->delete();
        $code = PairingCode::create([
            'person_id' => $person->id,
            'code' => PairingCode::generateCode(),
            'expires_at' => now()->addMinutes(config('checkin.pairing_code_ttl_minutes')),
        ]);

        return response()->json([
            'code' => $code->code,
            'url' => url('/pair'),
            'expires_at' => $code->expires_at->toIso8601String(),
            'minutes' => config('checkin.pairing_code_ttl_minutes'),
        ]);
    }

    private function telegramUser(Request $request): array
    {
        $user = TelegramInitData::validate(
            (string) $request->input('initData', $request->header('X-Telegram-Init-Data', '')),
            config('checkin.telegram_bot_token'),
            config('checkin.init_data_max_age'),
        );

        abort_if(! $user, 401, 'Please open this page from the Telegram bot.');

        return $user;
    }

    private function result(Person $person, Device $device): array
    {
        return [
            'ok' => true,
            'device' => $this->devicePayload($device),
            'person' => $this->personPayload($person->fresh()),
        ];
    }

    private function personPayload(Person $person): array
    {
        return [
            'real_name' => $person->real_name,
            'department' => $person->department,
            'devices' => $person->devices()->get()->map(fn (Device $d) => $this->devicePayload($d))->all(),
        ];
    }

    private function devicePayload(Device $d): array
    {
        return [
            'id' => $d->id,
            'label' => $d->label ?? 'Device',
            'mac' => $d->mac,
            'ip' => $d->last_ip,
            'ssid' => $d->ssid,
            'last_seen' => $d->last_seen_at?->toIso8601String(),
        ];
    }
}
