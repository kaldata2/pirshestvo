<?php

use App\Support\Lang;

if (! function_exists('lr')) {
    /** Адрес на страница на текущия език: lr('menu') -> /en/menu */
    function lr(string $name, mixed $params = [], ?string $locale = null): string
    {
        return route(($locale ?? app()->getLocale()).'.'.$name, $params);
    }
}

if (! function_exists('money')) {
    function money(?int $cents): string
    {
        return \App\Support\Money::format($cents);
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        try {
            return \App\Models\Setting::get($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }
}

if (! function_exists('flag')) {
    /** Плоско правоъгълно знаме (SVG от public/flags). */
    function flag(string $code, string $class = 'flag'): string
    {
        $flag = Lang::all()[$code]['flag'] ?? $code;

        return '<img class="'.$class.'" src="'.asset('flags/'.$flag.'.svg').'" alt="" width="20" height="14">';
    }
}

if (! function_exists('brand')) {
    /** Името на марката за показване: на кирилица на български, на латиница на другите езици. */
    function brand(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'bg' ? (string) config('site.brand') : 'Pirshestvo';
    }
}
