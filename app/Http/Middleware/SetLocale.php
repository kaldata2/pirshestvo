<?php

namespace App\Http\Middleware;

use App\Support\Lang;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next, string $locale)
    {
        // Изключен от админ панела език не е достъпен (основният е винаги включен).
        $enabled = (array) setting('site.languages', Lang::codes());
        if ($locale !== Lang::default() && ! in_array($locale, $enabled, true)) {
            abort(404);
        }
        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
