<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * "Запомни това устройство" за двуфакторния вход в панела: за 30 дни или завинаги.
 * В бисквитката е случаен знак, в базата само неговият хеш. Смяна на паролата забравя всички устройства.
 */
class TrustedDevices
{
    public const COOKIE = 'pir_device';

    public const OPTIONS = ['no' => 'Питай всеки път', '30' => 'Запомни това устройство за 30 дни', 'forever' => 'Запомни това устройство завинаги'];

    private static function passwordKey(User $user): string
    {
        return hash('sha256', (string) $user->getAuthPassword());
    }

    public static function remember(User $user, string $for): void
    {
        if (! in_array($for, ['30', 'forever'], true)) {
            return;
        }
        $token = Str::random(64);
        $id = DB::table('trusted_devices')->insertGetId([
            'user_id' => $user->id, 'token_hash' => hash('sha256', $token), 'password_key' => self::passwordKey($user),
            'agent' => mb_substr((string) request()->userAgent(), 0, 250),
            'expires_at' => $for === '30' ? now()->addDays(30) : null,
            'last_used_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $minutes = $for === '30' ? 60 * 24 * 30 : 60 * 24 * 365 * 5;
        Cookie::queue(Cookie::make(self::COOKIE, $id.'|'.$token, $minutes, '/', null, true, true, false, 'lax'));

        // Нищо не се пази вечно: изтеклите и неизползваните над 400 дни се изтриват.
        DB::table('trusted_devices')->where('expires_at', '<', now())->orWhere('last_used_at', '<', now()->subDays(400))->delete();
    }

    public static function trusts(User $user): bool
    {
        $parts = explode('|', (string) request()->cookie(self::COOKIE), 2);
        if (count($parts) !== 2 || ! ctype_digit($parts[0])) {
            return false;
        }
        $row = DB::table('trusted_devices')->where('id', (int) $parts[0])->where('user_id', $user->id)->first();
        if (! $row
            || ! hash_equals($row->token_hash, hash('sha256', $parts[1]))
            || ! hash_equals($row->password_key, self::passwordKey($user))
            || ($row->expires_at && now()->gt($row->expires_at))) {
            return false;
        }
        DB::table('trusted_devices')->where('id', $row->id)->update(['last_used_at' => now()]);

        return true;
    }

    public static function forget(User $user): int
    {
        return DB::table('trusted_devices')->where('user_id', $user->id)->delete();
    }
}
