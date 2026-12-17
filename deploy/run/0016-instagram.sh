#!/bin/bash
cd "$HOME/pirshestvo.bg" || exit 1
/opt/alt/php85/usr/bin/php artisan tinker --execute='App\Models\Setting::put("social.instagram", "https://www.instagram.com/pirshestvo.bg/"); echo "instagram: ".setting("social.instagram")." | firma: ".setting("company.name")." | tel: ".setting("company.phone").PHP_EOL;' 2>&1 | tail -1
