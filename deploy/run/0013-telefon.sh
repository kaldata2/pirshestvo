#!/bin/bash
# Телефонът на сайта: бизнес телефонът на еМеню вместо примерния от демо данните.
cd "$HOME/pirshestvo.bg" || exit 1
/opt/alt/php85/usr/bin/php artisan tinker --execute='App\Models\Setting::put("contact.phone", "+359 885 306 090"); echo "телефон: ".setting("contact.phone").PHP_EOL;' 2>&1 | tail -1
