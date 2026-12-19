<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Кеш на цели публични страници за гости. Ключът съдържа версия: всяка промяна
 * в съдържанието (продукт, категория, страница, настройка, отзив, галерия)
 * вдига версията и старият кеш просто спира да се ползва (изтича сам след срока).
 */
class PageCache
{
    public const TOKEN = '__PIR_CSRF__';

    public const TTL = 21600; // 6 часа

    private const SKIP = ['cart', 'checkout', 'order', 'account', 'login', 'register', 'forgot-password', 'reset-password', 'logout', 'newsletter', 'gift-voucher/', 'csrf-token', 'review/'];

    public static function flush(): void
    {
        try {
            Cache::forever('pagecache:v', (int) Cache::get('pagecache:v', 1) + 1);
        } catch (\Throwable) {
            // Без кеш сайтът работи и така.
        }
    }

    public static function key(Request $request): string
    {
        return 'pagecache:'.Cache::get('pagecache:v', 1).':'.sha1($request->getHost().'|'.$request->getPathInfo());
    }

    /** Дали тази заявка може да се вземе от кеша или да се запише в него. */
    public static function eligible(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->ajax() || $request->getQueryString() || ! setting('site.page_cache', true)) {
            return false;
        }
        if (auth()->check() || Cart::count() > 0) {
            return false;
        }
        if (! self::publicPage($request)) {
            return false;
        }
        $session = $request->hasSession() ? $request->session() : null;
        // Всяко еднократно съобщение (status, sent, errors, стари стойности...) прави страницата лична.
        if ($session && ($session->get('_flash.old', []) || $session->get('_flash.new', []) || $session->has('errors') || $session->has('_old_input'))) {
            return false;
        }

        return true;
    }

    /** Публична страница за гости: GET, не е количка, профил, вход, плащане или панел. */
    public static function publicPage(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->ajax()) {
            return false;
        }
        $path = trim(preg_replace('#^/(?:'.implode('|', array_keys(Lang::all())).')(?=/|$)#', '', $request->getPathInfo()), '/');
        foreach (self::SKIP as $skip) {
            if ($path === rtrim($skip, '/') || str_starts_with($path.'/', $skip) || str_starts_with($path, $skip)) {
                return false;
            }
        }

        return ! str_starts_with($path, trim((string) config('site.admin_path'), '/')) && ! str_starts_with($path, 'stripe');
    }
}
