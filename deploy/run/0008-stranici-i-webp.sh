#!/bin/bash
# Чернови на страниците и превръщане на демо снимките в WebP.
cd "$HOME/pirshestvo.bg" || exit 1
PHP=/opt/alt/php85/usr/bin/php
$PHP artisan db:seed --class=Database\\Seeders\\DemoSeeder --force 2>&1 | tail -1
$PHP artisan tinker --execute='App\Models\ProductImage::all()->each->save(); echo "webp снимки: ".App\Models\ProductImage::where("path","like","%.webp")->count()." от ".App\Models\ProductImage::count().PHP_EOL;' 2>&1 | tail -1
