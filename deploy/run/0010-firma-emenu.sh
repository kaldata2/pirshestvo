#!/bin/bash
# Фирмените данни на сайта: еМеню ЕООД (решение на Калин, 17.12.2026).
cd "$HOME/pirshestvo.bg" || exit 1
/opt/alt/php85/usr/bin/php artisan tinker --execute='use App\Models\Setting; Setting::put("company.name", "еМеню ЕООД"); Setting::put("company.address", "1324 София, жк. Люлин, бл. 805, вх. Б, ет. 5, ап. 42"); Illuminate\Support\Facades\Cache::flush(); echo "фирма: ".setting("company.name")." | ".setting("company.address").PHP_EOL;' 2>&1 | tail -1
