#!/bin/bash
# Сваля демо снимките от Unsplash (свободен лиценз), свързва storage и зарежда демо продуктите.
set -u
cd "$HOME/pirshestvo.bg" || exit 1
PHP=/opt/alt/php85/usr/bin/php
D=storage/app/public/demo
mkdir -p "$D"
for id in pa8x_wsPesI ZGgIYaL9lYk JK1Iog4H4u0 9FGGKVrqmCo QEWs1vPVpdw FjryWdaqGEc evVzeGJ0Dn4 ESxXLJW3B-k FHNJO45Qx_k YiaDJAjD1S0 rPkgYDh2bmo l1i4dlTN6Jg XwGoGiXPt_4 UFgGhJq5qAI clSY8Do8Gv4 Yw6fO5vewuw s8_RV7jXd9U fE1b8smeOM0 WbZesfqwR-A Dqtw32t3w2I _Zn_7FzoL1w F4qVqfkG2Aw; do
  [ -s "$D/$id.jpg" ] && continue
  final=$(curl -sL -o /dev/null -w '%{url_effective}' "https://unsplash.com/photos/$id/download?force=true")
  case "$final" in *images.unsplash.com*) curl -sL "${final}&w=1400&q=78&fm=jpg&fit=max" -o "$D/$id.jpg" ;; *) echo "снимка $id: не се свали ($final)";; esac
  [ -s "$D/$id.jpg" ] && echo "снимка $id: $(du -k "$D/$id.jpg" | cut -f1) KB"
done
$PHP artisan storage:link --force 2>&1 | tail -1
$PHP artisan db:seed --class=Database\\Seeders\\DemoSeeder --force 2>&1 | tail -3
$PHP artisan tinker --execute='echo "продукти: ".App\Models\Product::count().", снимки: ".App\Models\ProductImage::count().PHP_EOL;' 2>&1 | tail -2
