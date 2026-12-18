<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Защита на входа срещу отгатване на пароли (освен ограничението по IP в маршрута):
 * 5 грешни опита за един имейл - заключване за 15 минути, независимо от кой IP идват опитите.
 * Всяко следващо заключване в рамките на деня е по-дълго (15, 30, 60 минути... до 24 часа).
 */
class LoginGuard
{
    public const TRIES = 5;

    private static function key(string $email): string
    {
        return 'login:'.sha1(Str::lower(trim($email)));
    }

    /** Секунди до отключване; 0 - може да се опита. */
    public static function lockedFor(string $email): int
    {
        return RateLimiter::tooManyAttempts(self::key($email), self::TRIES) ? RateLimiter::availableIn(self::key($email)) : 0;
    }

    public static function failed(string $email): void
    {
        $strikes = RateLimiter::attempts(self::key($email).':locks');
        $minutes = min(1440, 15 * (2 ** $strikes));
        RateLimiter::hit(self::key($email), $minutes * 60);
        if (RateLimiter::tooManyAttempts(self::key($email), self::TRIES)) {
            RateLimiter::hit(self::key($email).':locks', 86400);
        }
    }

    public static function passed(string $email): void
    {
        RateLimiter::clear(self::key($email));
        RateLimiter::clear(self::key($email).':locks');
    }
}
