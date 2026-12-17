<?php

namespace App\Support;

/** Езиците на сайта (config/site.php). */
class Lang
{
    /** @return array<string, array> */
    public static function all(): array
    {
        return (array) config('site.languages');
    }

    public static function codes(): array
    {
        return array_keys(self::all());
    }

    public static function default(): string
    {
        return (string) config('site.default_language', 'bg');
    }

    public static function isDefault(?string $code = null): bool
    {
        return ($code ?? app()->getLocale()) === self::default();
    }

    /** Езикът според адреса (/en/...), когато middleware-ът за език още не е минал. */
    public static function fromRequest(): string
    {
        $first = request()->segment(1);

        return in_array($first, self::codes(), true) ? $first : self::default();
    }

    /** Адрес на същата страница на друг език. */
    public static function switchUrl(string $code): string
    {
        $path = trim(request()->path(), '/');
        $parts = $path === '' ? [] : explode('/', $path);
        if ($parts && in_array($parts[0], self::codes(), true)) {
            array_shift($parts);
        }
        if ($code !== self::default()) {
            array_unshift($parts, $code);
        }

        return url(implode('/', $parts));
    }
}
