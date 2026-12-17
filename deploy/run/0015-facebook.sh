#!/bin/bash
# Страницата във Facebook (създадена на 18.12.2026).
cd "$HOME/pirshestvo.bg" || exit 1
/opt/alt/php85/usr/bin/php artisan tinker --execute='App\Models\Setting::put("social.facebook", "https://www.facebook.com/profile.php?id=61597841005541"); echo "facebook: ".setting("social.facebook").PHP_EOL;' 2>&1 | tail -1
