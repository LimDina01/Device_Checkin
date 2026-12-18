<?php

namespace App\Support;

/**
 * Verifies Telegram Mini App initData.
 * https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app
 */
class TelegramInitData
{
    /**
     * Returns the Telegram user array when initData is genuine and fresh, otherwise null.
     */
    public static function validate(?string $initData, ?string $botToken, int $maxAgeSeconds = 86400): ?array
    {
        if (! $initData || ! $botToken) {
            return null;
        }

        parse_str($initData, $fields);
        $hash = $fields['hash'] ?? null;
        if (! is_string($hash) || $hash === '') {
            return null;
        }
        unset($fields['hash']);

        ksort($fields);
        $lines = [];
        foreach ($fields as $key => $value) {
            if (! is_string($value)) {
                return null;
            }
            $lines[] = $key.'='.$value;
        }
        $dataCheckString = implode("\n", $lines);

        $secret = hash_hmac('sha256', $botToken, 'WebAppData', true);
        $expected = hash_hmac('sha256', $dataCheckString, $secret);

        if (! hash_equals($expected, strtolower($hash))) {
            return null;
        }

        $authDate = (int) ($fields['auth_date'] ?? 0);
        if ($authDate <= 0 || (time() - $authDate) > $maxAgeSeconds) {
            return null;
        }

        $user = json_decode($fields['user'] ?? '', true);
        if (! is_array($user) || empty($user['id'])) {
            return null;
        }

        return $user;
    }

    /** Build signed initData (used by tests and local debugging). */
    public static function sign(array $user, string $botToken, ?int $authDate = null): string
    {
        $fields = [
            'auth_date' => (string) ($authDate ?? time()),
            'query_id' => 'test',
            'user' => json_encode($user),
        ];
        ksort($fields);
        $lines = [];
        foreach ($fields as $k => $v) {
            $lines[] = $k.'='.$v;
        }
        $secret = hash_hmac('sha256', $botToken, 'WebAppData', true);
        $fields['hash'] = hash_hmac('sha256', implode("\n", $lines), $secret);

        return http_build_query($fields, '', '&', PHP_QUERY_RFC3986);
    }
}
