// Истинските действия: всяка форма на сайта се попълва и изпраща, количката и поръчката се минават до края
// (с капаро - до страницата за плащане на тестовия Stripe), а в панела всяка страница с "Запази" се записва.
// На БГ и EN (и смяната към другите езици), на компютър и телефон. Една неуспешна стъпка не спира останалите.
// Пише flows.txt и снимка след всяко действие.
// node flows.mjs <адрес> <папка>
import { chromium } from 'playwright';
import fs from 'node:fs';
import { ADMIN, LANGS, pre, php, context, adminLogin, clientLogin, PASSWORD } from './common.mjs';

const [base, out] = process.argv.slice(2);
fs.mkdirSync(out + '/img', { recursive: true });
const product = php(`echo App\\Models\\Product::where('is_active', true)->where('min_qty', 1)->orderBy('sort_order')->value('slug');`);
const browser = await chromium.launch();
const lines = [];
let n = 0, seq = 0;
const path = (u) => u.replace(/^https?:\/\/[^/]+/, '');

const snap = async (page, name) => {
  const file = `img/${String(++n).padStart(4, '0')}-${name}.jpg`;
  await page.screenshot({ path: `${out}/${file}`, type: 'jpeg', quality: 55, fullPage: true }).catch(() => {});
  return file;
};
const watch = (page) => {
  const errs = [];
  page.on('pageerror', (e) => errs.push('JS: ' + e.message.split('\n')[0]));
  page.on('response', (r) => { if (r.status() >= 500 || r.status() === 419) errs.push(`HTTP ${r.status()} ${path(r.url())}`); });
  return errs;
};
// В CI всичко идва от един адрес: при 429 се чака минута и се опитва пак.
async function go(page, url) {
  for (let i = 0; i < 2; i++) {
    const r = await page.goto(url, { waitUntil: 'load' });
    if (!r || r.status() !== 429) return r;
    await page.waitForTimeout(62000);
  }
}
const visibleErrors = (page) => page.$$eval('.ferr, .err-box p, .flash-bad, [role=alert], .fi-fo-field-wrp-error-message', (els) =>
  els.filter((e) => e.offsetWidth || e.offsetHeight).map((e) => e.innerText.trim()).filter(Boolean).slice(0, 4)).catch(() => []);
const flash = (page) => page.$$eval('.flash', (els) => els.filter((e) => e.offsetWidth).map((e) => e.innerText.trim()).join(' / ')).catch(() => '');

// Само новото и промененото: WALK_FLOWS="event-calc,checkout" (части от имената на стъпките, "admin" за панела).
const ONLY = (process.env.WALK_FLOWS || '').split(',').map((x) => x.trim()).filter(Boolean);
const wanted = (name) => !ONLY.length || ONLY.some((o) => name.includes(o));

async function step(page, errs, name, fn) {
  if (!wanted(name)) return;
  errs.length = 0;
  let res = '';
  try { res = (await fn()) || ''; } catch (e) { res = 'НЕУСПЕХ: ' + e.message.split('\n')[0]; }
  const shown = await visibleErrors(page);
  const file = await snap(page, name);
  const bad = res.startsWith('НЕУСПЕХ') || errs.length;
  lines.push(`${bad ? '✗' : '✓'} ${name}: ${res}${shown.length ? ' | на екрана: ' + shown.join(' / ') : ''}${errs.length ? ' | ' + [...new Set(errs)].join(' ; ') : ''} (${file})`);
}

// Попълва видимите празни полета на формата с правдоподобни данни.
async function fill(form, lang, extra = {}) {
  const id = ++seq;
  await form.evaluate((f, { id, lang, extra }) => {
    const vis = (e) => !!(e.offsetWidth || e.offsetHeight || e.getClientRects().length);
    const set = (e, v) => { const p = Object.getPrototypeOf(e); Object.getOwnPropertyDescriptor(p, 'value').set.call(e, v); e.dispatchEvent(new Event('input', { bubbles: true })); e.dispatchEvent(new Event('change', { bubbles: true })); };
    for (const e of f.querySelectorAll('input, textarea, select')) {
      if (e.name === 'website' || e.type === 'hidden' || e.disabled || e.readOnly) continue;
      const nm = (e.name || '').toLowerCase();
      if (extra[nm] !== undefined) { set(e, extra[nm]); continue; }
      if (!vis(e) && e.tagName !== 'SELECT' && e.type !== 'radio' && e.type !== 'checkbox') continue;
      if (e.type === 'checkbox') { if (e.required || /terms|consent|agree/.test(nm)) { e.checked = true; e.dispatchEvent(new Event('change', { bubbles: true })); } continue; }
      if (e.type === 'radio') { if (!f.querySelector(`input[name="${CSS.escape(e.name)}"]:checked`)) { e.checked = true; e.dispatchEvent(new Event('change', { bubbles: true })); } continue; }
      if (e.tagName === 'SELECT') { if (!e.value && e.options.length > 1) { e.selectedIndex = 1; e.dispatchEvent(new Event('change', { bubbles: true })); } continue; }
      if (e.value) continue;
      let v = lang === 'bg' ? 'Иван Петров' : 'John Smith';
      if (e.type === 'email' || /mail/.test(nm)) v = `walk${id}-${Date.now() % 100000}@pirshestvo.bg`;
      else if (e.type === 'tel' || /phone|tel/.test(nm)) v = '0888123456';
      else if (e.type === 'password') v = 'Walk-pass-2026!x';
      else if (e.type === 'number') v = e.min && +e.min > 2 ? e.min : '2';
      else if (e.type === 'date') v = new Date(Date.now() + 864e5 * 10).toISOString().slice(0, 10);
      else if (e.type === 'time') v = '18:00';
      else if (/address/.test(nm)) v = 'бул. Витоша 10, София';
      else if (e.tagName === 'TEXTAREA' || /message|note|comment|details/.test(nm)) v = lang === 'bg' ? 'Проба от обиколката на сайта.' : 'A test from the site walk.';
      else if (/company|venue/.test(nm)) v = lang === 'bg' ? 'Фирма Проба' : 'Test Ltd';
      else if (/label/.test(nm)) v = lang === 'bg' ? 'Офис' : 'Office';
      set(e, v);
    }
  }, { id, lang, extra });
}

async function submit(page, form) {
  await page.waitForTimeout(5200); // защитата от ботове
  const before = page.url();
  const btn = form.locator('button[type=submit], button:not([type])').filter({ visible: true }).last();
  await Promise.all([page.waitForLoadState('load').catch(() => {}), btn.click({ timeout: 8000 })]);
  await page.waitForTimeout(1800);
  if ((await page.title()).match(/^429|Твърде много|Too many/)) return 'ОГРАНИЧЕНИЕ 429';
  const f = await flash(page);
  return `${path(before)} → ${path(page.url())}${f ? ' · ' + f : ''}`;
}

async function formStep(page, errs, name, url, selector, lang, extra = {}) {
  if (!wanted(name)) return;
  await step(page, errs, name, async () => {
    await go(page, url);
    const form = page.locator(selector).filter({ visible: true }).first();
    await form.waitFor({ timeout: 8000 });
    await fill(form, lang, extra);
    return submit(page, form);
  });
}

async function addToCart(page) {
  await go(page, base + `/p/${product}`);
  const before = Number(await page.locator('#cart-count').textContent().catch(() => '0')) || 0;
  await page.locator('form[data-add] button:not([type=button])').filter({ visible: true }).first().click();
  await page.waitForTimeout(1800);
  const after = Number(await page.locator('#cart-count').textContent()) || 0;
  if (after <= before) throw new Error(`броят в количката не се увеличи (${before} → ${after})`);
  return `в количката ${before} → ${after}`;
}

async function publicFlows(lang, view) {
  if (ONLY.length && ONLY.every((o) => o.startsWith('admin'))) return;
  const b = base + pre(lang);
  const ctx = await context(browser, view, lang);
  // Страницата за плащане на тестовия Stripe не се отваря наистина - стига адресът.
  let stripeUrl = '';
  await ctx.route(/checkout\.stripe\.com|stripe\.com\/pay/, (r) => { stripeUrl = r.request().url(); r.fulfill({ status: 200, contentType: 'text/html', body: '<h1>Stripe test</h1>' }); });
  const page = await ctx.newPage();
  page.setDefaultTimeout(12000);
  const errs = watch(page);
  const t = `${lang}-${view}`;

  await step(page, errs, `${t}-add-to-cart`, () => addToCart(page));
  await step(page, errs, `${t}-cart-qty`, async () => {
    await go(page, b + '/cart');
    const plus = page.locator('form.qty button[value]').filter({ visible: true }).last();
    await Promise.all([page.waitForLoadState('load'), plus.click()]);
    await page.waitForTimeout(800);
    return 'брой: ' + (await page.locator('#cart-count').textContent());
  });
  await formStep(page, errs, `${t}-promo`, b + '/cart', 'form.coupon:has(input[name=code])', lang, { code: 'PIRSHESTVO10' });
  await step(page, errs, `${t}-checkout-delivery`, async () => {
    await go(page, b + '/checkout');
    const form = page.locator('form:has([name=delivery_method])').first();
    await form.locator('[name=delivery_method][value=delivery]').check({ force: true }).catch(() => {});
    await form.locator('[name=payment][value=cash]').check({ force: true }).catch(() => {});
    await fill(form, lang, { address: 'бул. Витоша 10, София' });
    const r = await submit(page, form);
    if (!/\/order\//.test(page.url())) throw new Error('не стигна до страницата на поръчката: ' + r);
    return r;
  });
  await step(page, errs, `${t}-checkout-deposit-stripe`, async () => {
    stripeUrl = '';
    // 3 броя от продукта - над прага за капаро (100 €)
    await go(page, b + `/p/${product}`);
    await page.locator('.pdp-buy input[name=qty]').fill('3').catch(() => {});
    await page.locator('form[data-add] button:not([type=button])').filter({ visible: true }).first().click();
    await page.waitForTimeout(2000);
    await go(page, b + '/checkout');
    const form = page.locator('form:has([name=delivery_method])').first();
    await form.locator('[name=delivery_method][value=pickup]').check({ force: true }).catch(() => {});
    await form.locator('[name=payment][value=cash]').check({ force: true }).catch(() => {});
    await fill(form, lang);
    const r = await submit(page, form);
    await page.waitForTimeout(1500);
    const at = stripeUrl || (/stripe\.com|\/pay\/c\/cs_test/.test(page.url()) ? page.url() : '');
    if (!at) throw new Error('не отиде към страницата за плащане на Stripe: ' + r);
    return 'към Stripe: ' + at.slice(0, 70);
  });
  await step(page, errs, `${t}-event-calc`, async () => {
    await go(page, b + '/events');
    const form = page.locator('#evform');
    // датата и часът се избират както човек: от календара и от часовете
    await form.locator('[data-dp] .dp-show').click();
    await form.locator('[data-dp] .dp-pop button[data-m="1"]').click();
    await form.locator('[data-dp] .dp-pop button[data-d]:not([disabled])').nth(10).click();
    await form.locator('[data-tp] .dp-show').click();
    await form.locator('[data-tp] [data-t="18:30"]').click();
    await fill(form, lang);
    const r = await submit(page, form);
    const done = await page.locator('section.done').innerText().catch(() => '');
    if (!done) throw new Error('няма потвърждение след изпращане: ' + r);
    return r + ' · ' + done.trim();
  });
  await formStep(page, errs, `${t}-newsletter`, b + '/', 'form.news-form', lang);
  await formStep(page, errs, `${t}-contact`, b + '/contacts', 'main form.fstep', lang);
  await formStep(page, errs, `${t}-forgot`, b + '/forgot-password', 'main form.fstep', lang, { email: 'client@pirshestvo.bg' });
  await step(page, errs, `${t}-filters-live`, async () => {
    await go(page, b + '/menu');
    if (view === 'phone') {
      await page.locator('[data-open=filters]').filter({ visible: true }).first().click();
      await page.waitForTimeout(400);
    }
    const before = await page.locator('.shop article, .shop .card').count();
    if (view === 'phone') {
      await page.locator('#filters label.fchip').first().click();
    } else {
      await Promise.all([page.waitForLoadState('load'), page.locator('.diet-chips button.chip').filter({ visible: true }).first().click()]);
    }
    await page.waitForTimeout(2500);
    const after = await page.locator('.shop article, .shop .card').count();
    const open = view === 'phone' ? await page.locator('#filters').isVisible() : true;
    if (!page.url().includes('diet')) throw new Error('филтърът не се приложи веднага (адресът не се смени)');
    if (!open) throw new Error('прозорецът с филтрите се затвори след избора');
    return `продукти ${before} → ${after}, ${path(page.url())}${view === 'phone' ? ', прозорецът остава отворен' : ''}`;
  });
  await step(page, errs, `${t}-theme`, async () => {
    await go(page, b + '/');
    const before = await page.evaluate(() => document.documentElement.dataset.theme || 'dark');
    await page.locator('[data-theme-toggle]').filter({ visible: true }).first().click();
    const after = await page.evaluate(() => document.documentElement.dataset.theme);
    if (before === after) throw new Error('темата не се смени');
    await page.locator('[data-theme-toggle]').filter({ visible: true }).first().click();
    return `${before} → ${after} → обратно`;
  });
  await step(page, errs, `${t}-language`, async () => {
    const got = [];
    for (const l of LANGS) {
      if (l === lang) continue;
      await go(page, b + '/menu');
      await page.locator('.langbtn').filter({ visible: true }).first().click();
      const link = page.locator(`.dd.open a[hreflang="${l}"], .dd.open a[href$="/${l}/menu"], .dd.open a[lang="${l}"]`).first();
      await Promise.all([page.waitForLoadState('load'), link.click({ timeout: 5000 })]);
      const htmlLang = await page.evaluate(() => document.documentElement.lang);
      if (!htmlLang.startsWith(l)) throw new Error(`след избор на ${l} страницата е на ${htmlLang}`);
      got.push(l);
    }
    return 'смяна към ' + got.join(', ');
  });
  // Профил: регистрация, изход, вход, нов адрес, забравена парола (горе).
  await step(page, errs, `${t}-register`, async () => {
    await go(page, b + '/register');
    const form = page.locator('main form.fstep').first();
    await fill(form, lang, { password: 'Walk-pass-2026!x', password_confirmation: 'Walk-pass-2026!x' });
    const r = await submit(page, form);
    if (!/\/account/.test(page.url())) throw new Error('не влезе в профила след регистрация: ' + r);
    // изходът пренасочва към началото: чакаме го да свърши, преди следващата стъпка да отвори друга страница
    await Promise.all([page.waitForURL((u) => !u.pathname.includes('/account'), { timeout: 10000 }).catch(() => {}), page.locator('form[action$="/logout"] button').first().click().catch(() => {})]);
    await page.waitForLoadState('load');
    return r;
  });
  await step(page, errs, `${t}-login-and-address`, async () => {
    await clientLogin(page, b);
    if (!/\/account/.test(page.url())) throw new Error('входът не стигна до профила: ' + path(page.url()));
    const form = page.locator('form[action$="/account/addresses"]').first();
    await form.evaluate((f) => { const d = f.closest('details'); if (d) d.open = true; });
    await fill(form, lang, { label: 'Офис ' + view, address: 'ул. Граф Игнатиев 5, София' });
    const r = await submit(page, form);
    // изходът пренасочва към началото: чакаме го да свърши, преди следващата стъпка да отвори друга страница
    await Promise.all([page.waitForURL((u) => !u.pathname.includes('/account'), { timeout: 10000 }).catch(() => {}), page.locator('form[action$="/logout"] button').first().click().catch(() => {})]);
    await page.waitForLoadState('load');
    return r;
  });
  await step(page, errs, `${t}-pay-again`, async () => {
    // неплатена поръчка с карта на клиента (WalkSeeder): "Платете сега" отваря нова страница на Stripe
    await clientLogin(page, b);
    stripeUrl = '';
    await go(page, b + '/order/WPAY');
    const btn = page.locator('form.pay-again button');
    if (!(await btn.count())) throw new Error('няма бутон "Платете сега" на неплатената поръчка');
    const label = (await btn.innerText()).trim();
    await snap(page, `${t}-pay-again-page`);
    await btn.click();
    await page.waitForTimeout(2500);
    const at = stripeUrl || (/stripe\.com|\/pay\/c\/cs_test/.test(page.url()) ? page.url() : '');
    if (!at) throw new Error('бутонът не отвори страницата за плащане: ' + path(page.url()));
    await go(page, b + '/account');
    await Promise.all([page.waitForURL((u) => !u.pathname.includes('/account'), { timeout: 10000 }).catch(() => {}), page.locator('form[action$="/logout"] button').first().click().catch(() => {})]);
    await page.waitForLoadState('load');
    return label + ' → ' + at.slice(0, 60);
  });
  await ctx.close();
}

// Панелът: всяка страница с "Запази" се записва както е; таблиците - първият запис.
async function adminFlows(email, view) {
  if (ONLY.length && !ONLY.some((o) => o.startsWith('admin'))) return;
  const who = email.split('@')[0];
  const ctx = await context(browser, view);
  const page = await ctx.newPage();
  page.setDefaultTimeout(15000);
  const errs = watch(page);
  try { await adminLogin(page, base, email); } catch (e) { lines.push(`✗ admin-${who}-${view}-login: ${e.message.split('\n')[0]}`); await ctx.close(); return; }
  const links = [...new Set(await page.$$eval(`a[href*="${ADMIN}/"]`, (as) => as.map((a) => a.href.replace(/[?#].*$/, ''))))].filter((l) => l.startsWith(base) && !/logout|\/login/.test(l));
  for (const url of links) {
    const name = `admin-${who}-${view}-` + url.split(ADMIN + '/')[1].replace(/\//g, '_');
    await page.goto(url, { waitUntil: 'load' }).catch(() => {});
    await page.waitForTimeout(900);
    const edit = page.locator('table a[href*="/edit"]').first();
    if (await edit.count()) await Promise.all([page.waitForLoadState('load'), edit.click()]).catch(() => {});
    await page.waitForTimeout(600);
    const save = page.locator('form .fi-form-actions button[type=submit], .fi-page form button[type=submit], .fi-ac button[type=submit]').filter({ visible: true }).first();
    if (!(await save.count())) continue;
    await step(page, errs, name, async () => {
      await save.click();
      await page.waitForTimeout(2500);
      const note = await page.$$eval('.fi-no-notification', (ns) => ns.map((x) => x.innerText.replace(/\s+/g, ' ').trim()).join(' / ')).catch(() => '');
      const fieldErr = await page.$$eval('.fi-fo-field-wrp-error-message', (e) => e.map((x) => x.innerText.trim()).join(' / ')).catch(() => '');
      if (/error|грешка|не се зареди|не може/i.test(note) || fieldErr) throw new Error('известие: ' + note + (fieldErr ? ' | полета: ' + fieldErr : ''));
      if (!note) throw new Error('няма съобщение след "Запази"');
      return note + ' · ' + path(page.url());
    });
  }
  await ctx.close();
}

for (const view of ['desktop', 'phone']) {
  await publicFlows('bg', view);
  await publicFlows('en', view);
  await adminFlows('admin@pirshestvo.bg', view);
  await adminFlows('editor@pirshestvo.bg', view);
}
await browser.close();
fs.writeFileSync(`${out}/flows.txt`, lines.join('\n'));
console.log(lines.filter((l) => l.startsWith('✗')).join('\n') || 'всички стъпки минаха');
