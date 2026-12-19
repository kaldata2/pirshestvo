<?php

namespace App\Support;

/**
 * Текст от настройките, въведен на български (име и адрес на дружеството, работно време), за езиците
 * на латиница се показва транслитериран по официалната система (Закона за транслитерацията), а дните,
 * "и", "до", "от" и подобните думи в работното време се превеждат.
 */
class LocalText
{
    private const LATIN = ['en', 'de', 'fr', 'tr'];

    private const MAP = ['А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D', 'Е' => 'E', 'Ж' => 'Zh', 'З' => 'Z', 'И' => 'I', 'Й' => 'Y', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N', 'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'У' => 'U', 'Ф' => 'F', 'Х' => 'H', 'Ц' => 'Ts', 'Ч' => 'Ch', 'Ш' => 'Sh', 'Щ' => 'Sht', 'Ъ' => 'A', 'Ь' => 'Y', 'Ю' => 'Yu', 'Я' => 'Ya',
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sht', 'ъ' => 'a', 'ь' => 'y', 'ю' => 'yu', 'я' => 'ya'];

    /** Думи в работното време: [българска дума => ключ в lang/<език>/extra.php hours_words]. */
    private const WORDS = ['почивни дни' => 'closed', 'почивен ден' => 'closed', 'затворено' => 'closed', 'всеки ден' => 'daily', 'без почивен ден' => 'daily', 'празници' => 'holidays', 'и' => 'and', 'до' => 'to', 'от' => 'from'];

    private const DAYS = ['понеделник' => 1, 'вторник' => 2, 'сряда' => 3, 'четвъртък' => 4, 'петък' => 5, 'събота' => 6, 'неделя' => 7,
        'пон' => 1, 'вт' => 2, 'ср' => 3, 'чет' => 4, 'пет' => 5, 'съб' => 6, 'нед' => 7, 'пн' => 1, 'чт' => 4, 'пт' => 5, 'сб' => 6, 'нд' => 7];

    /** Име или адрес: на латиница за езиците на латиница, иначе както е въведено. */
    public static function name(?string $text, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return in_array($locale, self::LATIN, true) ? self::latin((string) $text) : (string) $text;
    }

    public static function latin(string $text): string
    {
        // "ия" в края на дума е "ia" (София - Sofia), иначе буква по буква.
        $text = preg_replace_callback('/ия(?=\P{L}|$)/u', fn () => 'ia', $text);
        $text = preg_replace_callback('/ИЯ(?=\P{L}|$)/u', fn () => 'IA', $text);

        return strtr($text, self::MAP);
    }

    /** Ред от работното време на езика на страницата. */
    public static function hours(string $line, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $line = str_replace(['—', '–'], '-', $line);
        if ($locale === 'bg') {
            return $line;
        }
        $line = preg_replace('/(\d)\s*ч\.?/u', '$1', $line); // 11:00ч. -> 11:00
        $words = (array) __('extra.hours_words', [], $locale);
        $fmt = new \IntlDateFormatter($locale, \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, 'UTC', null, 'EEEE');
        // първо фразите от няколко думи, после думите една по една
        foreach (self::WORDS as $bg => $key) {
            if (str_contains($bg, ' ') && isset($words[$key])) {
                $line = preg_replace('/(?<!\p{L})'.preg_quote($bg, '/').'(?!\p{L})/iu', $words[$key], $line);
            }
        }
        $line = preg_replace_callback('/\p{L}+\.?/u', function ($m) use ($fmt, $words) {
            $w = mb_strtolower(rtrim($m[0], '.'));
            if (isset(self::DAYS[$w])) {
                $day = $fmt->format(new \DateTime('2024-01-0'.self::DAYS[$w].' 12:00', new \DateTimeZone('UTC')));

                return mb_strtoupper(mb_substr($m[0], 0, 1)) === mb_substr($m[0], 0, 1) ? mb_convert_case($day, MB_CASE_TITLE) : $day;
            }
            if (isset(self::WORDS[$w]) && isset($words[self::WORDS[$w]])) {
                return $words[self::WORDS[$w]];
            }

            return $m[0];
        }, $line);

        return self::name($line, $locale);
    }
}
