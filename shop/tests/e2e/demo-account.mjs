// Public demo account: sees the bookings panel, shop orders and gift cards, nothing else, and no contact details.
// Usage: node demo-account.mjs [baseUrl] [outDir]
import { chromium } from 'playwright-core';
import { createRequire } from 'node:module';
import { mkdirSync } from 'node:fs';

const require = createRequire(import.meta.url);
const axeSource = require.resolve('axe-core/axe.min.js');
const base = process.argv[2] ?? 'http://localhost:8081';
const out = process.argv[3] ?? 'shots';
mkdirSync(out, { recursive: true });
let failed = 0;
const check = (ok, msg) => { console.log(`${ok ? 'ok  ' : 'FAIL'} ${msg}`); if (!ok) failed++; };

const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
const page = await browser.newPage({ viewport: { width: 1280, height: 900 }, locale: 'pl-PL' });
await page.goto(`${base}/wp-login.php`);
await page.fill('#user_login', 'demo');
await page.fill('#user_pass', 'lumi-demo');
await page.click('#wp-submit');
await page.waitForLoadState('networkidle');
check(page.url().includes('page=lumi-panel'), `after login the demo account lands in the bookings panel (${new URL(page.url()).search})`);

await page.goto(`${base}/wp-admin/admin.php?page=lumi-orders`);
check(page.url().includes('page=lumi-orders'), 'shop orders screen is open to the demo account');
const table = await page.locator('.wrap').innerText();
check(!/@/.test(table), 'no e-mail addresses on the orders screen');
check(/Anna [A-ZŁŚŻŹ]\./.test(table) && !/Testowa|Przykładowa/.test(table), 'surnames reduced to an initial');
if (/odstąpienie: /.test(table)) check(/odstąpienie: [\d,]+[\s\u00a0]zł( do zwrotu|, zwrócono)/.test(table), 'a withdrawal is visible with its amount');
await page.addScriptTag({ path: axeSource });
const v = await page.evaluate(async () => (await axe.run(document.querySelector('.wrap'), { runOnly: ['wcag2a', 'wcag2aa'] })).violations.map(x => x.id));
check(v.length === 0, `axe on the orders table: ${v.join(', ') || 0}`);
await page.screenshot({ path: `${out}/demo-orders.png` });

await page.goto(`${base}/wp-admin/admin.php?page=lumi-gift-cards`);
check(page.url().includes('page=lumi-gift-cards'), 'gift cards screen is open to the demo account');
// The demo account can settle a visit paid with a gift card (its form posts to admin-post.php).
const settle = page.locator('form.lumi-settle').first();
if (await settle.count()) {
  const held = await settle.locator('input[name="price"]').getAttribute('placeholder');
  await settle.locator('input[name="price"]').fill(String(held || '100'));
  await settle.getByRole('button', { name: 'Rozlicz' }).click();
  await page.waitForLoadState('load');
  const flash = await page.locator('.lumi-flash').first().innerText().catch(() => '');
  check(page.url().includes('page=lumi-gift-cards') && /Rozliczone/.test(flash), `the demo account settles a visit: "${flash.slice(0, 80)}"`);
} else {
  console.log('skip settling: no visit waits for a gift card settlement');
}

// Week view: a cell opens that day.
await page.goto(`${base}/wp-admin/admin.php?page=lumi-panel`);
await page.getByRole('button', { name: 'Tydzień', exact: true }).click();
const cell = page.locator('.lp-cell').first();
await cell.waitFor();
await cell.click();
check(await page.locator('.lp-cell').count() === 0 && await page.getByRole('button', { name: 'Wg osób' }).getAttribute('aria-pressed') !== 'false', 'a week cell opens the day view');

for (const path of ['admin.php?page=wc-orders', 'edit.php?post_type=product', 'admin.php?page=wc-settings', 'profile.php', 'index.php']) {
  const response = await page.goto(`${base}/wp-admin/${path}`);
  // WooCommerce refuses its own orders screen with 500 instead of 403; what matters is that nothing is shown.
  const refused = [403, 500].includes(response.status()) && !/Anna|zł/.test(await page.locator('body').innerText());
  check(page.url().includes('page=lumi-panel') || refused, `${path}: back to the panel or refused (${response.status()})`);
}
await browser.close();
console.log(failed ? `FAILED: ${failed}` : 'all checks passed');
process.exitCode = failed ? 1 : 0;
