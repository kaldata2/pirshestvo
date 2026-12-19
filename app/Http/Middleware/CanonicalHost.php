<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Един адрес на сайта: www води към адреса без www, а /index.php/... - към чистия адрес (301). */
class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $main = parse_url((string) config('app.url'), PHP_URL_HOST);
        $path = $request->getPathInfo();
        $www = $main && $request->getHost() === 'www.'.$main;
        $index = str_starts_with($request->getRequestUri(), '/index.php');
        if (($www || $index) && in_array($request->method(), ['GET', 'HEAD'], true)) {
            $uri = $index ? preg_replace('#^/index\.php#', '', $request->getRequestUri()) : $request->getRequestUri();
            $uri = $uri === '' || $uri[0] !== '/' ? '/'.$uri : $uri;

            return redirect()->away('https://'.($main ?: $request->getHost()).$uri, 301);
        }

        return $next($request);
    }
}
