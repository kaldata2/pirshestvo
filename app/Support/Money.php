<?php

namespace App\Support;

/**
 * Суми: в базата винаги цели евроцентове. Показване само през Money::format(),
 * според езика (config/site.php -> languages.*.money).
 */
class Money
{
    public static function format(?int $cents, ?string $locale = null): string
    {
        $cents ??= 0;
        $locale ??= app()->getLocale();
        $style = config("site.languages.$locale.money") ?? config('site.languages.bg.money');
        $symbol = config('site.currency.symbol', '€');
        $decimals = $cents % 100 === 0 ? 0 : 2;
        $number = number_format($cents / 100, $decimals, $style['decimal'], $style['group'] === ' ' ? "\u{00A0}" : $style['group']);
        $space = $style['space'] ? "\u{00A0}" : '';

        return $style['symbol'] === 'before' ? $symbol.$space.$number : $number.$space.$symbol;
    }

    /** Как се пише сума на езика - за скриптове в браузъра (moneyText). */
    public static function style(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $style = config("site.languages.$locale.money") ?? config('site.languages.bg.money');

        return ['symbol' => config('site.currency.symbol', '€'), 'before' => $style['symbol'] === 'before', 'space' => (bool) $style['space'],
            'decimal' => $style['decimal'], 'group' => $style['group'] === ' ' ? "\u{00A0}" : $style['group']];
    }

    /** От текст в админ панела ("12,50") към центове. */
    public static function toCents(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) round(((float) str_replace([' ', ','], ['', '.'], (string) $value)) * 100);
    }
}
