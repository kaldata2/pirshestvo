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
        $response = $next($request);
        if ($request->cookies->has((string) config('session.cookie')) || ! PageCache::publicPage($request)
            || $response->getStatusCode() !== 200 || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }
        foreach ($response->headers->getCookies() as $cookie) {
            $response->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());
        }
        $response->headers->set('Cache-Control', 'public, max-age=0, s-maxage=600');
        $response->headers->set('X-Guest-Page', '1');

        return $response;
    }
}
