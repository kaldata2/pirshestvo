<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Правните страници на всички езици (18.12.2026). Пипа само текст, който не е редактиран в панела:
 * празен, "текстът предстои" или старата чернова. Редактираното в панела остава.
 */
class PageTranslationsSeeder extends Seeder
{
    public function run(): void
    {
        $bg = require __DIR__.'/data/pages.php';
        $old = require __DIR__.'/data/pages.bg-2026-12-17.php';
        $todo = ['Текстът предстои.', 'This text is coming soon.', ''];
        $langs = [];
        foreach (['en', 'de', 'fr', 'ru', 'uk', 'tr'] as $l) {
            $langs[$l] = require __DIR__."/data/pages.$l.php";
        }

        foreach (Page::all() as $page) {
            $body = (array) $page->body;
            $title = (array) $page->title;
            $slug = $page->slug;
            $cur = trim((string) ($body['bg'] ?? ''));
            if (isset($bg[$slug]) && (in_array($cur, $todo, true) || $cur === trim($old[$slug] ?? '-'))) {
                $body['bg'] = $bg[$slug];
            }
            foreach ($langs as $l => $data) {
                if (isset($data[$slug]) && in_array(trim((string) ($body[$l] ?? '')), $todo, true)) {
                    $body[$l] = $data[$slug];
                }
                if (isset($data['_titles'][$slug]) && trim((string) ($title[$l] ?? '')) === '') {
                    $title[$l] = $data['_titles'][$slug];
                }
            }
            $page->update(['body' => $body, 'title' => $title]);
        }
    }
}
