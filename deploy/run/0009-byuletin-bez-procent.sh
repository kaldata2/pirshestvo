#!/bin/bash
# Бюлетинът не обещава отстъпка: записаната стойност 10 става 0.
cd "$HOME/pirshestvo.bg" || exit 1
/opt/alt/php85/usr/bin/php artisan tinker --execute='App\Models\Setting::put("mkt.newsletter_discount", 0); Illuminate\Support\Facades\Cache::flush(); echo "отстъпка за бюлетина: ".setting("mkt.newsletter_discount").PHP_EOL;' 2>&1 | tail -1
