<?php

namespace App\Models\Concerns;

use App\Support\Lang;

/**
 * Полета с превод: в базата JSON {"bg": "...", "en": "..."}.
 * $model->tr('name') връща текста на текущия език, а ако го няма - на основния.
 */
trait HasTranslations
{
    public function tr(string $field, ?string $locale = null): string
    {
        $values = (array) ($this->{$field} ?? []);
        $locale ??= app()->getLocale();

        // Липсващ превод: английски, после основният език.
        foreach ([$locale, 'en', Lang::default()] as $code) {
            if (! empty($values[$code])) {
                return (string) $values[$code];
            }
        }

        return (string) (collect($values)->filter()->first() ?? '');
    }
}
