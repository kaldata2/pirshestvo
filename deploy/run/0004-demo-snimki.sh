#!/bin/bash
# Демо снимки от Unsplash (свободен лиценз), смалени до 1400 px, и повторно зареждане на демо данните.
set -u
cd "$HOME/pirshestvo.bg" || exit 1
PHP=/opt/alt/php85/usr/bin/php
D=storage/app/public/demo
mkdir -p "$D"; n=0
for pair in pa8x_wsPesI=photo-1774806267007-d3f220542037 ZGgIYaL9lYk=photo-1577906096429-f73c2c312435 JK1Iog4H4u0=photo-1761315412730-a6f67208b78d 9FGGKVrqmCo=photo-1786918467065-e58e2d8f03d4 QEWs1vPVpdw=photo-1786918517795-c3abeee741c2 FjryWdaqGEc=photo-1505575967455-40e256f73376 evVzeGJ0Dn4=photo-1781714534211-3236a60d9ce4 ESxXLJW3B-k=photo-1640323391688-26f3cf082e30 FHNJO45Qx_k=photo-1616631124348-c63521eb484c YiaDJAjD1S0=photo-1626628577132-f1e88acdd92c rPkgYDh2bmo=photo-1506280754576-f6fa8a873550 l1i4dlTN6Jg=photo-1623962470382-a01d602b3a16 XwGoGiXPt_4=photo-1739323980973-f83926f85b43 UFgGhJq5qAI=photo-1682264974040-c3b3ff2063e2 clSY8Do8Gv4=photo-1687258921651-924ebfd72452 Yw6fO5vewuw=photo-1760023570385-ee484f7076b3 s8_RV7jXd9U=photo-1568897798550-91c8caffe391 fE1b8smeOM0=photo-1531594652722-292a43e752b4 WbZesfqwR-A=photo-1558326567-98ae2405596b Dqtw32t3w2I=photo-1741241857736-362d7513e34c _Zn_7FzoL1w=photo-1490474418585-ba9bad8fd0ea F4qVqfkG2Aw=photo-1594978583693-8dfdfc93f052; do
  id="${pair%%=*}"; photo="${pair#*=}"
  [ -s "$D/$id.jpg" ] || curl -sfL "https://images.unsplash.com/$photo?w=1400&q=78&fm=jpg&fit=max" -o "$D/$id.jpg"
  if file "$D/$id.jpg" 2>/dev/null | grep -q JPEG; then n=$((n+1)); else rm -f "$D/$id.jpg"; echo "снимка $id: не се свали"; fi
done
echo "свалени снимки: $n"
$PHP artisan db:seed --class=Database\\Seeders\\DemoSeeder --force 2>&1 | tail -2
$PHP artisan tinker --execute='echo "продукти: ".App\Models\Product::count().", снимки: ".App\Models\ProductImage::count().", страници: ".App\Models\Page::count().PHP_EOL;' 2>&1 | tail -1
for u in / /menu /p/kanapeta-asorti /events /cart /login /register /contacts /en /de/menu /sitemap.xml /llms.txt /robots.txt /upravlenie/login /page/terms /nyama-takava; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' -H 'Host: pirshestvo.bg' -H 'X-Forwarded-Proto: https' "http://127.0.0.1$u") $u"
done
tail -n 5 storage/logs/laravel-$(date +%Y-%m-%d).log 2>/dev/null | cut -c1-300
