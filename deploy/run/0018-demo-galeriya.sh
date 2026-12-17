#!/bin/bash
# Демонстрационна галерия със снимки от Unsplash (свободен лиценз). Албумите са с адрес demo-...
# и се изтриват преди пускането на сайта (виж docs/01-plan.md).
set -u
cd "$HOME/pirshestvo.bg" || exit 1
D=storage/app/public/gallery/2026/12/18
mkdir -p "$D"; n=0
for p in 1775126964424-913480443772 1723832348140-a2d9eb1753b1 1772404245181-3701c768fe06 1677768061409-3d4fbd0250d1 1674965381554-955d6a573354 1785672951683-dba4e3867b8a 1758810743028-6b8e150ec98f \
         1555244162-803834f70033 1576842546422-60562b9242ae 1722477936580-84aa10762b0b 1671612451404-f4f8fc5fe25e 1660120447916-123439b05c40 1651964060295-ef9e1ee08667 1724218012292-5548214cc2d2 1769638913840-2ca96d90e8a9 \
         1635341108990-9201f2f48625 1676734628558-624737d3e094 1676027647672-1230463791a9 1616668856493-9df876327739 1729708475294-fb3be3809dcb 1612285344291-8a3378992bcb 1787298523112-968cb08a5af4; do
  f="$D/demo-$p.jpg"
  [ -s "$f" ] || curl -sfL "https://images.unsplash.com/photo-$p?w=1600&q=78&fm=jpg&fit=max" -o "$f"
  if file "$f" 2>/dev/null | grep -q JPEG; then n=$((n+1)); else rm -f "$f"; echo "снимка $p: не се свали"; fi
done
echo "свалени снимки: $n"
cat > /tmp/pir-demo-gallery.php <<'PHP'
use App\Models\GalleryAlbum;
$dir = 'gallery/2026/12/18/demo-';
GalleryAlbum::where('slug', 'like', 'demo-%')->get()->each->delete();
$albums = [
  ['demo-svatba-boyana', 'Сватба в Бояна', 'Wedding in Boyana', 'Вечеря за 120 гости: хапки при посрещането, основно ястие и сладка маса.', 'Dinner for 120 guests: welcome bites, main course and a dessert table.', 20,
   ['1775126964424-913480443772', '1723832348140-a2d9eb1753b1', '1772404245181-3701c768fe06', '1677768061409-3d4fbd0250d1', '1674965381554-955d6a573354', '1785672951683-dba4e3867b8a', '1758810743028-6b8e150ec98f']],
  ['demo-koledno-firmeno-parti', 'Коледно фирмено парти', 'Christmas company party', 'Шведска маса за 60 души с топли и студени предястия.', 'Buffet for 60 people with hot and cold starters.', 40,
   ['1555244162-803834f70033', '1576842546422-60562b9242ae', '1722477936580-84aa10762b0b', '1671612451404-f4f8fc5fe25e', '1660120447916-123439b05c40', '1651964060295-ef9e1ee08667', '1724218012292-5548214cc2d2', '1769638913840-2ca96d90e8a9']],
  ['demo-rozhden-den-v-gradinata', 'Рожден ден в градината', 'Garden birthday party', 'Летен празник на открито с плата, салати и торта.', 'Outdoor summer party with platters, salads and a cake.', 70,
   ['1635341108990-9201f2f48625', '1676734628558-624737d3e094', '1676027647672-1230463791a9', '1616668856493-9df876327739', '1729708475294-fb3be3809dcb', '1612285344291-8a3378992bcb', '1787298523112-968cb08a5af4']],
];
foreach ($albums as $i => [$slug, $bg, $en, $dbg, $den, $days, $photos]) {
  $a = GalleryAlbum::create(['slug' => $slug, 'title' => ['bg' => $bg, 'en' => $en], 'description' => ['bg' => $dbg, 'en' => $den], 'event_date' => now()->subDays($days)->toDateString(), 'is_active' => true, 'sort_order' => $i]);
  foreach ($photos as $j => $p) {
    if (is_file(storage_path('app/public/'.$dir.$p.'.jpg'))) {
      $a->photos()->create(['path' => $dir.$p.'.jpg', 'alt' => ['bg' => $bg, 'en' => $en], 'sort_order' => $j]);
    }
  }
}
App\Support\PageCache::flush();
echo 'демо албуми: '.GalleryAlbum::where('slug', 'like', 'demo-%')->count().', снимки: '.App\Models\GalleryPhoto::where('path', 'like', $dir.'%')->count().PHP_EOL;
PHP
/opt/alt/php85/usr/bin/php artisan tinker --execute="$(cat /tmp/pir-demo-gallery.php)" 2>&1 | tail -2
rm -f /tmp/pir-demo-gallery.php
for u in / /gallery /gallery/demo-svatba-boyana /reviews; do echo "$(curl -s -o /dev/null -w '%{http_code}' "https://pirshestvo.bg$u") $u"; done
