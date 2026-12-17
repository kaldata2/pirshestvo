#!/bin/bash
# Номерът на Google Analytics (собственост pirshestvo.bg в профила на Kaldata).
cd "$HOME/pirshestvo.bg" || exit 1
/opt/alt/php85/usr/bin/php artisan tinker --execute='App\Models\Setting::put("analytics.ga_id", "G-FLK0EKQEYZ"); Illuminate\Support\Facades\Cache::flush(); echo "GA: ".setting("analytics.ga_id").PHP_EOL;' 2>&1 | tail -1
