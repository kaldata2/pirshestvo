#!/bin/bash
# Фирмените данни на еМеню отново (бяха презаписани от формата с настройки).
cd "$HOME/pirshestvo.bg" || exit 1
/opt/alt/php85/usr/bin/php artisan tinker --execute='use App\Models\Setting; Setting::put("company.name", "еМеню ЕООД"); Setting::put("company.address", "1324 София, жк. Люлин, бл. 805, вх. Б, ет. 5, ап. 42"); Setting::put("contact.phone", "+359 885 306 090"); echo setting("company.name")." | ".setting("company.address")." | ".setting("contact.phone").PHP_EOL;' 2>&1 | tail -1
