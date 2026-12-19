// Общи неща за обиколката (crawl.mjs и flows.mjs): езиците, входът в панела с двуфакторен код, php.
import { execSync } from 'node:child_process';
import crypto from 'node:crypto';

export const ADMIN = '/upravlenie';
export const PASSWORD = 'Walk-pass-2026!';
export const TOTP_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
export const LANGS = ['bg', 'en', 'de', 'fr', 'ru', 'uk', 'tr'];
export const pre = (l) => (l === 'bg' ? '' : '/' + l);
export const VIEWS = {
  desktop: { viewport: { width: 1366, height: 860 }, deviceScaleFactor: 1 },
  phone: { viewport: { width: 390, height: 844 }, deviceScaleFactor: 1, isMobile: true, hasTouch: true },
};
export const php = (code) => execSync('php artisan tinker', { cwd: '../..', input: code }).toString().trim().split('\n').pop();

// Код за двуфакторния вход (RFC 6238, 30 секунди, 6 цифри).
export function totp(secret = TOTP_SECRET) {
  const alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  let bits = '';
  for (const c of secret.replace(/=+$/, '')) bits += alpha.indexOf(c).toString(2).padStart(5, '0');
  const key = Buffer.from(bits.match(/.{8}/g).map((b) => parseInt(b, 2)));
  const ctr = Buffer.alloc(8);
  ctr.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
  const h = crypto.createHmac('sha1', key).update(ctr).digest();
  const o = h[h.length - 1] & 15;
  return String((h.readUInt32BE(o) & 0x7fffffff) % 1e6).padStart(6, '0');
}

// Нов браузърен контекст: бисквитките са отказани (лентата не пречи), темата е по подразбиране.
export async function context(browser, view, lang = 'bg') {
  const ctx = await browser.newContext({ ...VIEWS[view], locale: lang === 'bg' ? 'bg-BG' : lang });
  await ctx.addInitScript(() => { try { localStorage.setItem('pir-consent', 'no'); localStorage.setItem('langbar-x', '1'); } catch (e) {} });
  return ctx;
}

let lastWindow = -1;

// Вход в панела: имейл и парола, после кодът от приложението.
export async function adminLogin(page, base, email) {
  await page.goto(base + ADMIN + '/login', { waitUntil: 'networkidle' });
  await page.locator('input[type=email]:visible, input[autocomplete=username]:visible, input[id$="email"]:visible').first().fill(email);
  await page.locator('input[type=password]:visible').first().fill(PASSWORD);
  await page.locator('button[type=submit]').filter({ visible: true }).first().click();
  const code = page.locator('input[autocomplete="one-time-code"], input[inputmode="numeric"], input[id*="code"]').filter({ visible: true }).first();
  await code.waitFor({ timeout: 20000 });
  // нов код, ако текущият изтича до секунди; един код не се приема два пъти, затова следващ вход чака нов
  if (30 - (Math.floor(Date.now() / 1000) % 30) < 4) await page.waitForTimeout(4500);
  while (Math.floor(Date.now() / 30000) === lastWindow) await page.waitForTimeout(1000);
  lastWindow = Math.floor(Date.now() / 30000);
  await code.fill(totp());
  // формата често се изпраща сама след шестата цифра; иначе - бутонът
  await page.waitForTimeout(1500);
  if (page.url().endsWith('/login')) await page.locator('button[type=submit]').filter({ visible: true }).last().click({ timeout: 5000 }).catch(() => {});
  await page.waitForURL((u) => !u.pathname.endsWith('/login'), { timeout: 30000 });
  await page.waitForTimeout(1200);
}

// Вход на клиента в сайта.
export async function clientLogin(page, base, email = 'client@pirshestvo.bg') {
  await page.goto(base + '/login', { waitUntil: 'load' });
  await page.fill('form.fstep input[name=email]', email);
  await page.fill('form.fstep input[name=password]', PASSWORD);
  await Promise.all([page.waitForLoadState('load'), page.locator('form.fstep button[type=submit], form.fstep button:not([type])').first().click()]);
  await page.waitForTimeout(800);
}
