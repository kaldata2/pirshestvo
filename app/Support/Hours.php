<?php

namespace App\Support;

/** Работното време от настройките, ред по ред (нов ред, а в стария запис - запетая или точка и запетая). */
class Hours
{
    public static function lines(): array
    {
        $raw = trim((string) setting('contact.hours', ''));
        if ($raw === '') {
            return ['-'];
        }
        $parts = preg_split(str_contains($raw, "\n") ? '/\R+/' : '/\s*[,;]\s*(?=\D)/u', $raw);

        return array_values(array_map(fn ($l) => LocalText::hours($l), array_filter(array_map('trim', $parts))));
    }
}
