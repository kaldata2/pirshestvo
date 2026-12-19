// Обиколка на целия сайт и панела (правило: всичко се изпробва преди "готово").
// Публичните страници на всички езици, на компютър (1366 px) и телефон (390 px); връзките от тях
// (по най-много 2 от един вид); профилът на клиента; панелът като администратор и като редактор
// (всички връзки от менюто, "Нов" и първия запис за редакция). Пише report.txt и снимка на всяка страница.
// node crawl.mjs <адрес> <папка>
import { chromium } from 'playwright';
import fs from 'node:fs';
import { ADMIN, LANGS, pre, php, context, adminLogin, clientLogin } from './common.mjs';

const [base, out] = process.argv.slice(2);
fs.mkdirSync(out + '/img', { recursive: true });

const slugs = JSON.parse(php(`echo json_encode([
  'cat' => App\\Models\\Category::where('is_active', true)->orderBy('sort_order')->value('slug'),
  'product' => App\\Models\\Product::where('is_active', true)->orderBy('sort_order')->value('slug'),
  'package' => App\\Models\\Package::where('is_active', true)->orderBy('sort_order')->value('slug'),
  'album' => App\\Models\\GalleryAlbum::where('is_active', true)->value('slug'),
  'order' => App\\Models\\Order::whereNotNull('user_id')->value('number'),
]);`));

const browser = await chromium.launch();
const report = [];
let shot = 0;
const KEY_RE = /\b(shop|extra|seo|validation|auth|passwords|pagination)\.[a-z][a-z0-9_]*(\.[a-z0-9_]+)*\b|filament[a-z-]*::[a-z][\w./-]*/;
const ENGLISH = /\b(Save|Cancel|Delete|Edit|Create|Search|Filter|Filters|Loading|Actions|Showing|results|per page|Previous|Next|No records|Select|Required|Submit|Close|Open|Remove|Upload|Download)\b/g;

async function check(page, url, tag, lang) {
  // езикът по адреса (връзките водят и към другите езици)
  if (!url.includes(ADMIN)) { const m = url.replace(base, '').match(/^\/(en|de|fr|ru|uk|tr)(?=\/|$|\?)/); lang = m ? m[1] : 'bg'; }
  const issues = [];
  const errs = [];
  const onErr = (e) => errs.push('JS: ' + e.message.split('\n')[0]);
  const onCon = (m) => {
    if (m.type() !== 'error') return;
    const t = m.text();
    if (/Failed to load resource: the server responded with a status of (404|429)|favicon|tile\.openstreetmap|challenges\.cloudflare/.test(t)) return;
    errs.push('console: ' + t.slice(0, 180));
  };
  const bad = [];
  const onResp = (r) => { const s = r.status(); if (s >= 400 && !/tile\.openstreetmap|googletagmanager|facebook|nominatim|nyama-takava/.test(r.url())) bad.push(`${s} ${r.url().replace(/^https?:\/\/[^/]+/, '')}`); };
  const onFail = (r) => { if (!/tile\.openstreetmap|googletagmanager|facebook|cloudflare|\/delivery\/check/.test(r.url())) bad.push(`неуспешна ${r.url().replace(/^https?:\/\/[^/]+/, '').slice(0, 90)} (${r.failure()?.errorText})`); };
  page.on('pageerror', onErr); page.on('console', onCon); page.on('response', onResp); page.on('requestfailed', onFail);
  let status = 0;
  try {
    const r = await page.goto(url, { waitUntil: 'load', timeout: 45000 });
    status = r ? r.status() : 0;
    if (status === 429) { await page.waitForTimeout(61000); const r2 = await page.goto(url, { waitUntil: 'load' }); status = r2 ? r2.status() : 0; }
    await page.waitForTimeout(1200);
  } catch (e) { issues.push('LOAD: ' + e.message.split('\n')[0]); }
  const expect404 = url.includes('nyama-takava');
  if (status >= 400 && !(expect404 && status === 404)) issues.push('HTTP ' + status);
  if (expect404 && status !== 404) issues.push('страницата за грешка връща ' + status + ' вместо 404');
  const isAdmin = url.includes(ADMIN);
  const info = await page.evaluate(({ lang, keyRe, eng, isAdmin }) => {
    const vis = (el) => !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
    const text = document.body ? document.body.innerText : '';
    const res = {};
    res.overflow = document.documentElement.scrollWidth - window.innerWidth;
    if (res.overflow > 2) {
      const over = [];
      document.querySelectorAll('body *').forEach((el) => {
        const b = el.getBoundingClientRect();
        if (b.right > window.innerWidth + 2 && b.width > 0 && vis(el) && getComputedStyle(el).position !== 'fixed') {
          over.push((el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + '.' + [...el.classList].slice(0, 2).join('.')).slice(0, 60) + (el.innerText ? ' "' + el.innerText.trim().slice(0, 25) + '"' : ''));
        }
      });
      res.overWho = [...new Set(over)].slice(-4);
    }
    res.h1 = [...document.querySelectorAll('h1')].filter(vis).length;
    res.noAlt = [...document.querySelectorAll('img:not([alt])')].map((i) => i.getAttribute('src')).slice(0, 3);
    res.keys = [...new Set(text.match(new RegExp(keyRe, 'g')) || [])].slice(0, 5);
    res.dash = (text.match(/[^\n]{0,30}[—–][^\n]{0,30}/g) || []).slice(0, 3);
    res.title = document.title;
    const leaves = [...document.querySelectorAll('body *')].filter((e) => e.children.length === 0 && vis(e) && !e.closest('svg, [lang]:not(html), .langs, script, style, code'));
    const leafText = leaves.map((e) => e.innerText || e.getAttribute('placeholder') || '').join(' ');
    res.english = lang === 'bg' ? [...new Set(leafText.match(new RegExp(eng, 'g')) || [])].slice(0, 6) : [];
    res.cyrillic = ['en', 'de', 'fr', 'tr'].includes(lang) && !isAdmin && !location.pathname.includes('/account') ? [...new Set(leafText.match(/[А-Яа-яЁёЇїІіЄєҐґ]{3,}(?:\s+[А-Яа-я]{2,})*/g) || [])].filter((w) => !/^(Български|Русский|Українська)$/.test(w)).slice(0, 5) : [];
    res.tableScroll = [...document.querySelectorAll('[class*="fi-ta-content"]')].some((t) => t.scrollWidth > t.clientWidth + 2);
    res.filamentErr = !!document.querySelector('.fi-no-notification') && /Error while loading|There was an error|Възникна грешка/.test(text);
    return res;
  }, { lang, keyRe: KEY_RE.source, eng: ENGLISH.source, isAdmin }).catch(() => ({}));
  if (info.overflow > 2) issues.push(`излиза встрани с ${info.overflow}px: ${(info.overWho || []).join(', ')}`);
  if (!isAdmin && info.h1 === 0) issues.push('няма H1');
  if (!isAdmin && info.h1 > 1) issues.push(`${info.h1} H1`);
  if (info.noAlt?.length) issues.push('картинки без alt: ' + info.noAlt.join(', '));
  if (info.keys?.length) issues.push('непреведени ключове: ' + info.keys.join(', '));
  if (info.dash?.length) issues.push('дълго тире: ' + info.dash.join(' | '));
  if (info.english?.length) issues.push('английски думи на БГ: ' + info.english.join(', '));
  if (info.cyrillic?.length) issues.push('български текст на ' + lang + ': ' + info.cyrillic.join(' | '));
  if (info.filamentErr) issues.push('грешка при зареждане в панела');
  if (info.tableScroll && tag.includes('desktop')) issues.push('таблица с долен скрол');
  issues.push(...[...new Set(errs)].slice(0, 4));
  issues.push(...[...new Set(bad)].slice(0, 4).map((b) => 'заявка ' + b));
  const file = `img/${String(++shot).padStart(4, '0')}-${tag}.jpg`;
  await page.screenshot({ path: `${out}/${file}`, type: 'jpeg', quality: 50 }).catch(() => {});
  page.off('pageerror', onErr); page.off('console', onCon); page.off('response', onResp); page.off('requestfailed', onFail);
  report.push({ tag, url, title: info.title, file, issues });
}

const SEEDS = ['/', '/menu', `/menu/${slugs.cat}`, `/p/${slugs.product}`, '/menu?diet[]=vegetarian', '/menu?sort=price_asc', '/menus', `/menus/${slugs.package}`,
  '/cart', '/checkout', '/events', '/office', '/contacts', '/reviews', '/gallery', `/gallery/${slugs.album}`, '/gift-voucher', '/delivery',
  '/login', '/register', '/forgot-password', '/page/about', '/page/delivery', '/page/terms', '/page/privacy', '/page/cookies', '/page/accessibility', '/page/ai',
  '/nyama-takava-stranitsa'];

// Публичните страници на един език; на БГ и EN на компютър - и връзките от тях.
async function crawlSite(lang, view, follow) {
  const ctx = await context(browser, view, lang);
  const page = await ctx.newPage();
  // в количката има нещо, за да се видят количката и поръчката пълни
  await page.goto(base + pre(lang) + `/p/${slugs.product}`, { waitUntil: 'load' }).catch(() => {});
  await page.locator('form[data-add] button').first().click().catch(() => {});
  await page.waitForTimeout(1500);
  const seen = new Set();
  const queue = SEEDS.map((p) => base + pre(lang) + p);
  const perKind = {};
  while (queue.length && seen.size < 90) {
    const url = queue.shift();
    const key = url.replace(/#.*$/, '');
    if (seen.has(key)) continue;
    const kind = key.replace(base, '').replace(/^\/(en|de|fr|ru|uk|tr)(?=\/)/, '').replace(/\/(p|menus|menu|gallery|page)\/[^/?]+.*$/, '/$1/*').replace(/\?.*$/, '?*');
    if (/\/\*$|\?\*$/.test(kind) && !SEEDS.some((s) => base + pre(lang) + s === key)) { perKind[kind] = (perKind[kind] || 0) + 1; if (perKind[kind] > 2) continue; }
    seen.add(key);
    await check(page, url, `${lang}-${view}`, lang);
    if (follow) {
      const links = await page.$$eval('a[href]', (as) => as.map((a) => a.href)).catch(() => []);
      for (const l of links) {
        if (!l.startsWith(base) || /\/upravlenie|logout|\/stripe|\.(png|jpg|jpeg|webp|svg|pdf|xml|txt)(\?|$)|mailto:|tel:|#/.test(l)) continue;
        if (!seen.has(l)) queue.push(l);
      }
    }
  }
  await ctx.close();
}

// Профилът на клиента.
async function crawlAccount(lang, view) {
  const ctx = await context(browser, view, lang);
  const page = await ctx.newPage();
  await clientLogin(page, base + pre(lang));
  for (const p of ['/account', `/account/orders/${slugs.order}`, '/checkout']) await check(page, base + pre(lang) + p, `account-${lang}-${view}`, lang);
  await ctx.close();
}

// Панелът: всички връзки от менюто, "Нов" и първия запис за редакция във всеки раздел.
async function crawlAdmin(email, view) {
  const who = email.split('@')[0];
  const ctx = await context(browser, view);
  const page = await ctx.newPage();
  page.setDefaultTimeout(20000);
  try { await adminLogin(page, base, email); } catch (e) {
    const file = `img/${String(++shot).padStart(4, '0')}-admin-login-${who}-${view}.jpg`;
    await page.screenshot({ path: `${out}/${file}`, type: 'jpeg', quality: 60, fullPage: true }).catch(() => {});
    fs.writeFileSync(`${out}/admin-login-${who}-${view}.html`, await page.content().catch(() => ''));
    report.push({ tag: `admin-${who}-${view}`, url: page.url(), file, issues: ['ВХОД: ' + e.message.split('\n')[0]] });
    await ctx.close(); return;
  }
  const links = new Set(await page.$$eval(`a[href*="${ADMIN}"]`, (as) => as.map((a) => a.href.replace(/[?#].*$/, ''))).catch(() => []));
  links.add(base + ADMIN);
  const list = [...links].filter((l) => l.startsWith(base) && !/logout|\/login/.test(l));
  const done = new Set();
  for (const url of list) {
    if (done.has(url)) continue;
    done.add(url);
    await check(page, url, `admin-${who}-${view}`, 'bg');
    if (view !== 'desktop') continue;
    const extra = await page.$$eval('a[href$="/create"], table a[href*="/edit"]', (as) => as.map((a) => a.href.replace(/[?#].*$/, ''))).catch(() => []);
    for (const e of [extra.find((l) => l.endsWith('/create')), extra.find((l) => l.endsWith('/edit'))]) if (e && !done.has(e) && e.startsWith(base)) list.push(e);
  }
  await ctx.close();
}

// Само новото и промененото: WALK_PAGES="/events,/contacts" (и "/upravlenie/..." за панела) - без връзките от тях.
const ONLY = (process.env.WALK_PAGES || '').split(',').map((x) => x.trim()).filter(Boolean);
if (ONLY.length) {
  SEEDS.length = 0;
  SEEDS.push(...ONLY.filter((p) => p.startsWith('/') && !p.startsWith(ADMIN)));
}
// Само дадените страници от панела, като администратор.
async function crawlAdminOnly(paths, view) {
  const ctx = await context(browser, view);
  const page = await ctx.newPage();
  try { await adminLogin(page, base, 'admin@pirshestvo.bg'); } catch (e) { report.push({ tag: `admin-${view}`, url: ADMIN, file: '', issues: ['ВХОД: ' + e.message.split('\n')[0]] }); await ctx.close(); return; }
  for (const p of paths) await check(page, base + p, `admin-admin-${view}`, 'bg');
  await ctx.close();
}

for (const view of ['desktop', 'phone']) {
  if (ONLY.length) {
    for (const lang of LANGS) if (SEEDS.length) await crawlSite(lang, view, false);
    if (ONLY.includes('admin')) { await crawlAdmin('admin@pirshestvo.bg', view); await crawlAdmin('editor@pirshestvo.bg', view); }
    else if (ONLY.some((p) => p.startsWith(ADMIN))) await crawlAdminOnly(ONLY.filter((p) => p.startsWith(ADMIN)), view);
    continue;
  }
  for (const lang of LANGS) await crawlSite(lang, view, view === 'desktop' && (lang === 'bg' || lang === 'en'));
  await crawlAccount('bg', view);
  await crawlAccount('en', view);
  await crawlAdmin('admin@pirshestvo.bg', view);
  await crawlAdmin('editor@pirshestvo.bg', view);
}
await browser.close();

fs.writeFileSync(`${out}/report.json`, JSON.stringify(report, null, 1));
const bad = report.filter((r) => r.issues.length);
const lines = [`Страници: ${report.length}, с бележки: ${bad.length}`, ''];
for (const r of bad) lines.push(`[${r.tag}] ${r.url.replace(/^https?:\/\/[^/]+/, '')}  (${r.file})`, ...r.issues.map((i) => '   - ' + i));
fs.writeFileSync(`${out}/report.txt`, lines.join('\n'));
console.log(lines.slice(0, 3).join('\n'));
