<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/** Пази готовия HTML на публичните страници за гости; CSRF кодът се слага наново при всяко показване. */
class CachePages
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! PageCache::eligible($request)) {
            return $next($request);
        }
        $key = PageCache::key($request);
        try {
            $html = Cache::get($key);
        } catch (\Throwable) {
            $html = null;
        }
        if (is_string($html)) {
            return response(str_replace(PageCache::TOKEN, csrf_token(), $html), 200, ['Content-Type' => 'text/html; charset=UTF-8', 'X-Page-Cache' => 'HIT']);
        }

        $response = $next($request);
        if ($response->getStatusCode() === 200 && str_contains((string) $response->headers->get('Content-Type'), 'text/html') && ! $response->headers->has('Set-Cookie-Skip')) {
            $content = (string) $response->getContent();
            try {
                Cache::put($key, str_replace(csrf_token(), PageCache::TOKEN, $content), PageCache::TTL);
            } catch (\Throwable) {
            }
            $response->headers->set('X-Page-Cache', 'MISS');
        }

        return $response;
    }
}
