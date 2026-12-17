#!/bin/bash
# Демо готови менюта (адрес demo-...) и радиуси на демо зоните за картата. Изтриват се преди пускането.
cd "$HOME/pirshestvo.bg" || exit 1
PHP=/opt/alt/php85/usr/bin/php
$PHP artisan migrate --force 2>&1 | tail -2
$PHP artisan db:seed --class=Database\\Seeders\\PackageDemoSeeder --force 2>&1 | tail -2
$PHP artisan tinker --execute='App\Support\PageCache::flush(); echo "менюта: ".App\Models\Package::count().", позиции: ".App\Models\PackageSlot::count().", зони с радиус: ".App\Models\DeliveryZone::whereNotNull("radius_km")->count().PHP_EOL;' 2>&1 | tail -1
for u in /menus /menus/demo-menyu-klasik /delivery /menu /account /en/menus; do echo "$(curl -s -o /dev/null -w '%{http_code}' "https://pirshestvo.bg$u") $u"; done
curl -s -X POST -H 'Accept: application/json' -H 'Content-Type: application/json' https://pirshestvo.bg/delivery/check -d '{"address":"бул. Витоша 1"}' | head -c 300; echo
grep -h "production.ERROR" storage/logs/laravel-$(date +%Y-%m-%d).log 2>/dev/null | tail -n 4 | cut -c1-330
