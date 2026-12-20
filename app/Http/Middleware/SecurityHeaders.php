<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $h = $response->headers;
        $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $h->set('X-Content-Type-Options', 'nosniff');
        // Докато сайтът не е пуснат - нищо в Google (и за снимки, PDF и др., не само за страниците).
        if (! setting('site.indexing', false)) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('X-Frame-Options', 'DENY');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        // Сайтът не зарежда нищо отвън (шрифтовете са наши). Админ панелът има свои нужди и е без CSP.
        if (! $request->is(config('site.admin_path'), config('site.admin_path').'/*', 'livewire*')) {
            $h->set('Content-Security-Policy', "default-src 'self'; img-src 'self' data: https://*.google-analytics.com https://www.googletagmanager.com https://www.facebook.com https://tile.openstreetmap.org; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com https://www.googletagmanager.com https://connect.facebook.net; frame-src https://challenges.cloudflare.com; connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com https://www.facebook.com https://connect.facebook.net; font-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self' https://checkout.stripe.com");
        }

        return $response;
    }
}
