// Shipping and refunding from "Zamówienia sklepu" (demo account): withdraw from a paid order online, then the salon
// refunds it through Stripe (test mode) with one button; another paid order is marked as shipped.
// Usage: node refund.mjs <paidOrderId> <email> [baseUrl] [outDir]   (needs the demo mail preview: lumi_mail_preview)
import { chromium } from 'playwright-core';
import { mkdirSync } from 'node:fs';

const [orderId, email] = [process.argv[2], process.argv[3]];
const base = process.argv[4] ?? 'http://localhost:8081';
const out = process.argv[5] ?? 'shots';
if (!orderId || !email) throw new Error('Usage: node refund.mjs <paidOrderId> <email>');
mkdirSync(out, { recursive: true });
let failed = 0;
const check = (ok, msg) => { console.log(`${ok ? 'ok  ' : 'FAIL'} ${msg}`); if (!ok) failed++; };

const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
const page = await browser.newPage({ viewport: { width: 1280, height: 900 }, locale: 'pl-PL' });

// 1. The customer withdraws online (link from the demo mail preview).
await page.goto(`${base}/odstapienie/`);
await page.getByLabel('Numer zamówienia').fill(orderId);
await page.getByLabel('E-mail podany przy zamówieniu').fill(email);
await page.getByRole('button', { name: 'Wyślij link' }).click();
await page.waitForLoadState('load');
const link = await page.locator('.lumi-demo-mail a[href*="odstapienie"]').getAttribute('href');
check(Boolean(link), 'withdrawal link shown in the demo mail preview');
await page.goto(link);
for (const box of await page.getByRole('checkbox').all()) await box.check();
await page.getByRole('button', { name: 'Potwierdzam odstąpienie' }).click();
await page.waitForLoadState('load');
const amount = (await page.locator('.lumi-withdraw-main').innerText()).match(/Do zwrotu: ([\d,]+)/)?.[1];
check(Boolean(amount), `withdrawal stored, to refund ${amount} zł`);

// 2. The salon (demo account) refunds it with one button.
await page.goto(`${base}/wp-login.php`);
await page.fill('#user_login', 'demo');
await page.fill('#user_pass', 'lumi-demo');
await page.click('#wp-submit');
await page.waitForLoadState('networkidle');
await page.goto(`${base}/wp-admin/admin.php?page=lumi-orders`);
const row = page.locator('tr', { has: page.locator('td', { hasText: new RegExp(`^${orderId}$`) }) });
await row.getByRole('button', { name: /^Zwróć/ }).click();
await page.waitForLoadState('load');
const flash = await page.locator('.lumi-flash').innerText().catch(() => '');
check(/Zwrócono/.test(flash), `refund through Stripe: "${flash.slice(0, 90)}"`);
const after = await page.locator('tr', { has: page.locator('td', { hasText: new RegExp(`^${orderId}$`) }) }).innerText();
check(/zwrócono/.test(after) && !/Zwróć/.test(after), 'the row shows the refund and no second refund button');
await page.screenshot({ path: `${out}/orders-refund.png` });

// 3. Another paid order is marked as shipped.
const ship = page.getByRole('button', { name: 'Oznacz jako wysłane' }).first();
if (await ship.count()) {
  await ship.click();
  await page.waitForLoadState('load');
  check(/oznaczone jako wysłane/.test(await page.locator('.lumi-flash').innerText().catch(() => '')), 'an order is marked as shipped');
}
await browser.close();
console.log(failed ? `FAILED: ${failed}` : 'all checks passed');
process.exitCode = failed ? 1 : 0;
