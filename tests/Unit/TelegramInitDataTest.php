<?php

namespace Tests\Unit;

use App\Support\TelegramInitData;
use PHPUnit\Framework\TestCase;

class TelegramInitDataTest extends TestCase
{
    private const TOKEN = '123456:TEST-TOKEN';

    public function test_valid_init_data_returns_user(): void
    {
        $init = TelegramInitData::sign(['id' => 42, 'first_name' => 'Dara', 'username' => 'dara'], self::TOKEN);

        $user = TelegramInitData::validate($init, self::TOKEN);

        $this->assertSame(42, $user['id']);
        $this->assertSame('dara', $user['username']);
    }

    public function test_tampered_init_data_is_rejected(): void
    {
        $init = TelegramInitData::sign(['id' => 42, 'first_name' => 'Dara'], self::TOKEN);
        $tampered = str_replace('42', '43', $init);

        $this->assertNull(TelegramInitData::validate($tampered, self::TOKEN));
    }

    public function test_wrong_bot_token_is_rejected(): void
    {
        $init = TelegramInitData::sign(['id' => 42], self::TOKEN);

        $this->assertNull(TelegramInitData::validate($init, '999:OTHER'));
    }

    public function test_old_init_data_is_rejected(): void
    {
        $init = TelegramInitData::sign(['id' => 42], self::TOKEN, time() - 90000);

        $this->assertNull(TelegramInitData::validate($init, self::TOKEN, 86400));
    }

    public function test_missing_token_or_data_is_rejected(): void
    {
        $this->assertNull(TelegramInitData::validate('', self::TOKEN));
        $this->assertNull(TelegramInitData::validate('user=x&hash=abc', null));
    }
}
