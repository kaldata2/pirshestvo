<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Публичните страници за нов посетител (без бисквитка на сесията) са еднакви за всички
 * и не слагат бисквитки - така могат да се кешират цели (в Cloudflare). Сесия се отваря
 * чак при първото действие: скриптът взима свеж CSRF код от /csrf-token, преди да изпрати форма.
 */
class GuestPagesWithoutCookies
{
    public function handle(Request $request, Closure $next): Response
    {
        $guest = self::isNewGuest($request);
        // Нов посетител на публична страница: сесията е само в паметта - без ред в базата за всяко отваряне
        // (ботове, Google, Cloudflare). Истинска сесия се отваря при първото действие (/csrf-token).
        if ($guest) {
            config(['session.driver' => 'array']);
        }
        $response = $next($request);
        if (! $guest || $response->getStatusCode() !== 200 || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }
        foreach ($response->headers->getCookies() as $cookie) {
            $response->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());
        }
        $response->headers->set('Cache-Control', 'public, max-age=0, s-maxage=600');
        $response->headers->set('X-Guest-Page', '1');

        return $response;
    }

    /** Без бисквитка на сесията и без "Запомни ме" (влязъл клиент с изтекла сесия не е гост). */
    private static function isNewGuest(Request $request): bool
    {
        if ($request->cookies->has((string) config('session.cookie')) || ! PageCache::publicPage($request)) {
            return false;
        }
        foreach ($request->cookies->keys() as $name) {
            if (str_starts_with((string) $name, 'remember_')) {
                return false;
            }
        }

        return true;
    }
}
