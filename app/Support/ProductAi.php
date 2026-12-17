<?php

namespace App\Support;

/** Помощ от изкуствения интелект за продуктите: описание, състав, алергени и превод. Човек преглежда и запазва. */
class ProductAi
{
    public const TEXT_FIELDS = ['name', 'short', 'description', 'ingredients'];

    private const NAMES = ['bg' => 'Bulgarian', 'en' => 'English', 'de' => 'German', 'fr' => 'French', 'ru' => 'Russian', 'uk' => 'Ukrainian', 'tr' => 'Turkish'];

    /** Кратко и подробно описание, състав, алергени и знаци за хранене по името на продукта (на български). */
    public static function describe(string $name, ?string $current = null): array
    {
        $prompt = "You help a catering company in Bulgaria write its online menu in Bulgarian. Product: \"{$name}\"."
            .($current ? " Current description: \"{$current}\"." : '')
            ."\nWrite in natural Bulgarian, plain style, no exaggeration, only the plain hyphen \"-\" (never long dashes):"
            ."\n- short: one line up to 60 characters with the main ingredients"
            ."\n- description: 1-2 appetising sentences, up to 220 characters"
            ."\n- ingredients: the usual ingredients, comma-separated"
            ."\nAlso list the EU allergens the product usually contains, using only these codes: ".implode(', ', config('site.allergens')).'.'
            ."\nAnd the diet tags that certainly apply, using only these codes: ".implode(', ', config('site.diets')).'.'
            ."\nReturn ONLY JSON: {\"short\":\"...\",\"description\":\"...\",\"ingredients\":\"...\",\"allergens\":[\"milk\"],\"diets\":[\"vegetarian\"]}";
        $data = Ai::json(Ai::ask($prompt, 1200)) ?? [];

        return [
            'short' => mb_substr(trim((string) ($data['short'] ?? '')), 0, 255),
            'description' => mb_substr(trim((string) ($data['description'] ?? '')), 0, 1000),
            'ingredients' => mb_substr(trim((string) ($data['ingredients'] ?? '')), 0, 1000),
            'allergens' => array_values(array_intersect(config('site.allergens'), (array) ($data['allergens'] ?? []))),
            'diets' => array_values(array_intersect(config('site.diets'), (array) ($data['diets'] ?? []))),
        ];
    }

    /**
     * Превежда българските текстове на всички останали езици на сайта.
     *
     * @param  array<string, string>  $bg  поле => български текст
     * @return array<string, array<string, string>> поле => [език => превод]
     */
    public static function translate(array $bg): array
    {
        $bg = array_filter(array_map(fn ($v) => trim((string) $v), $bg));
        $targets = array_values(array_diff(Lang::codes(), [Lang::default()]));
        if (! $bg || ! $targets) {
            return [];
        }
        $langs = implode(', ', array_map(fn ($c) => $c.' = '.(self::NAMES[$c] ?? $c), $targets));
        $prompt = "Translate these catering menu texts from Bulgarian into: {$langs}."
            ."\nTranslate naturally, the way a local caterer would write a menu in that language, not word for word. Keep dish names that are international (bruschetta, macarons). Keep it as short as the original. Use only the plain hyphen \"-\"."
            ."\nTexts (JSON, key => Bulgarian text):\n".json_encode($bg, JSON_UNESCAPED_UNICODE)
            ."\nReturn ONLY this JSON with every \"...\" replaced by the translation, nothing else:\n"
            .json_encode(array_map(fn () => array_fill_keys($targets, '...'), $bg), JSON_UNESCAPED_UNICODE);
        $data = Ai::json(Ai::ask($prompt, 6000)) ?? [];
        $out = [];
        foreach (array_keys($bg) as $field) {
            foreach ($targets as $code) {
                // Приема и двата реда на влагане: поле -> език и език -> поле.
                $text = trim((string) ($data[$field][$code] ?? $data[$code][$field] ?? ''));
                if ($text !== '' && $text !== '...') {
                    $out[$field][$code] = mb_substr($text, 0, $field === 'name' || $field === 'short' ? 255 : 2000);
                }
            }
        }

        return $out;
    }
}
