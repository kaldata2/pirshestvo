#!/bin/bash
# Правните страници на всички езици (само нередактираните текстове).
cd "$HOME/pirshestvo.bg" || exit 1
PHP=/opt/alt/php85/usr/bin/php
$PHP artisan db:seed --class=Database\\Seeders\\PageTranslationsSeeder --force 2>&1 | tail -1
$PHP artisan tinker --execute='App\Support\PageCache::flush(); foreach (App\Models\Page::all() as $p) echo $p->slug.": ".implode(",", array_keys(array_filter((array) $p->body))).PHP_EOL;' 2>&1 | tail -8
