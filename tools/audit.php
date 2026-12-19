<?php
// Еднократна проверка по правилата на "БГ Сайт": вика се от deploy/run, пише отчет и нищо друго.
$base = 'https://pirshestvo.bg';
function get($url, $head = false, $follow = false) {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_HEADER => 1, CURLOPT_NOBODY => $head, CURLOPT_FOLLOWLOCATION => $follow,
        CURLOPT_TIMEOUT => 20, CURLOPT_ENCODING => '', CURLOPT_HTTPHEADER => ['Accept-Encoding: br, gzip'], CURLOPT_USERAGENT => 'Mozilla/5.0 (pirshestvo audit)']);
    $r = curl_exec($c); $code = curl_getinfo($c, CURLINFO_HTTP_CODE); $hs = curl_getinfo($c, CURLINFO_HEADER_SIZE);
    $loc = curl_getinfo($c, CURLINFO_REDIRECT_URL); curl_close($c);
    return [$code, strtolower(substr((string) $r, 0, $hs)), substr((string) $r, $hs), $loc];
}
function h($hdr, $name) { return preg_match('/^'.preg_quote($name, '/').':\s*(.*)$/mi', $hdr, $m) ? trim($m[1]) : '-'; }
echo "== Заглавки на началната\n";
[$c, $hd] = get("$base/", true);
foreach (['content-encoding', 'strict-transport-security', 'content-security-policy', 'set-cookie', 'cf-cache-status', 'cache-control', 'x-content-type-options', 'referrer-policy', 'x-frame-options', 'permissions-policy'] as $n) echo "$n: ".substr(h($hd, $n), 0, 140)."\n";
echo "\n== Пренасочвания\n";
foreach (['http://pirshestvo.bg/', 'https://www.pirshestvo.bg/', 'http://www.pirshestvo.bg/', 'https://pirshestvo.com/', 'https://pirshestvo.bg/index.php', 'https://pirshestvo.bg/menu/', 'https://pirshestvo.bg/MENU'] as $u) { [$c, , , $l] = get($u, true); echo "$u -> $c $l\n"; }
echo "\n== Статични файлове\n";
[, , $home] = get("$base/");
preg_match_all('/(?:href|src)="([^"]+\.(?:css|js|woff2|svg|webp|jpg|png)[^"]*)"/', $home, $m);
foreach (array_slice(array_unique($m[1]), 0, 14) as $u) { $u = str_starts_with($u, 'http') ? $u : $base.$u; [$c, $hd, $body] = get($u); echo "$c ".h($hd, 'content-encoding')." | ".h($hd, 'cache-control')." | ".strlen($body)."B | ".str_replace($base, '', $u)."\n"; }
echo "\n== Грешки\n";
foreach (['/nyama-takava-stranica', '/upravlenie', '/robots.txt', '/sitemap.xml', '/llms.txt', '/favicon.ico'] as $p) { [$c, $hd, $b] = get($base.$p); echo "$p -> $c ".(str_contains($b, 'ПИР') ? 'с марката' : '')."\n"; }
echo "\n== Страници от sitemap\n";
[, , $sm] = get("$base/sitemap.xml");
preg_match_all('#<loc>([^<]+)</loc>#', $sm, $mm);
$urls = $mm[1];
foreach ($urls as $u) if (str_contains($u, 'sitemap') && str_ends_with($u, '.xml')) { [, , $s2] = get($u); preg_match_all('#<loc>([^<]+)</loc>#', $s2, $m2); $urls = array_merge($urls, $m2[1]); }
$urls = array_values(array_filter(array_unique($urls), fn ($u) => ! str_ends_with($u, '.xml')));
echo count($urls)." адреса\n";
$issues = [];
foreach ($urls as $u) {
    [$c, $hd, $b] = get($u);
    $p = str_replace($base, '', $u);
    if ($c != 200) { $issues[] = "$p код $c"; continue; }
    if (h($hd, 'set-cookie') !== '-') $issues[] = "$p слага бисквитка";
    libxml_use_internal_errors(true); $d = new DOMDocument(); $d->loadHTML('<?xml encoding="utf-8"?>'.$b); $x = new DOMXPath($d);
    $h1 = $x->query('//h1')->length; if ($h1 != 1) $issues[] = "$p H1=$h1";
    foreach (['//title' => 'title', '//meta[@name="description"]/@content' => 'description', '//link[@rel="canonical"]/@href' => 'canonical', '//meta[@property="og:image"]/@content' => 'og:image', '//html/@lang' => 'lang', '//script[@type="application/ld+json"]' => 'schema', '//main' => 'main', '//header' => 'header', '//footer' => 'footer', '//a[contains(@class,"skip")]|//a[@href="#main"]' => 'skip'] as $q => $n) if (! $x->query($q)->length) $issues[] = "$p без $n";
    $t = trim($x->query('//title')->item(0)?->textContent ?? ''); if (mb_strlen($t) > 70) $issues[] = "$p дълго заглавие ".mb_strlen($t);
    $de = $x->query('//meta[@name="description"]/@content')->item(0)?->nodeValue ?? ''; if (mb_strlen($de) < 50 || mb_strlen($de) > 170) $issues[] = "$p описание ".mb_strlen($de)." знака";
    $can = $x->query('//link[@rel="canonical"]/@href')->item(0)?->nodeValue; if ($can && $can !== $u) $issues[] = "$p canonical -> $can";
    if (! $x->query('//link[@hreflang="x-default"]')->length) $issues[] = "$p без x-default";
    foreach ($x->query('//img[not(@alt)]') as $i) $issues[] = "$p картинка без alt ".$i->getAttribute('src');
    foreach ($x->query('//input[not(@type="hidden") and not(@type="submit") and not(@type="button")]|//select|//textarea') as $in) {
        $id = $in->getAttribute('id'); $ok = $in->getAttribute('aria-label') || $in->getAttribute('aria-labelledby') || $in->parentNode->nodeName === 'label' || ($id && $x->query("//label[@for='$id']")->length);
        $anc = $in; while ($anc = $anc->parentNode) if ($anc->nodeName === 'label') $ok = true;
        if ($in->getAttribute('tabindex') === '-1' || str_contains($in->getAttribute('class'), 'trap') || $in->getAttribute('aria-hidden') === 'true') $ok = true;
        if (! $ok) $issues[] = "$p поле без етикет ".$in->getAttribute('name');
    }
    foreach ($x->query('//a[not(normalize-space()) and not(@aria-label) and not(.//img[@alt!=""]) and not(.//*[@aria-label])]|//button[not(normalize-space()) and not(@aria-label) and not(@title)]') as $a) $issues[] = "$p връзка/бутон без име ".$a->getAttribute('href').$a->getAttribute('class');
    foreach ($x->query('//a[@href]/@href') as $a) { $hr = $a->nodeValue; if (str_starts_with($hr, $base) || str_starts_with($hr, '/')) $links[$hr] = $p; }
    if (preg_match('/[—–]/u', strip_tags(preg_replace('#<script.*?</script>#s', '', $b)))) $issues[] = "$p има дълго тире";
}
echo "\n== Връзки вътре в сайта\n";
foreach (array_keys($links ?? []) as $l) { if (str_contains($l, '#') || str_contains($l, 'logout')) continue; $full = str_starts_with($l, '/') ? $base.$l : $l; [$c] = get($full, true); if (! in_array($c, [200, 301, 302])) $issues[] = "връзка $l ($c) от ".$links[$l]; }
echo "\n== Проблеми (".count($issues).")\n".implode("\n", array_unique($issues))."\n";
