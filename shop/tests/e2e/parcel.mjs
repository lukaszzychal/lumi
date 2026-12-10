// Parcel locker delivery end to end: prices, picker, server-side check, card payment, order page and e-mail,
// then free delivery from 199 zł. Needs Stripe TEST keys in .env and scripts/stripe-listen.sh running.
// Usage: node parcel.mjs [baseUrl] [outDir]
import { chromium } from 'playwright-core';
import { createRequire } from 'node:module';
import { mkdirSync } from 'node:fs';

const require = createRequire(import.meta.url);
const axeSource = require.resolve('axe-core/axe.min.js');
const base = process.argv[2] ?? 'http://localhost:8081';
const out = process.argv[3] ?? 'shots';
const mailpit = process.env.MAILPIT ?? 'http://localhost:8026';
mkdirSync(out, { recursive: true });
let failed = 0;
const check = (ok, msg) => { console.log(`${ok ? 'ok  ' : 'FAIL'} ${msg}`); if (!ok) failed++; };

const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, locale: 'pl-PL' });
const page = await ctx.newPage();
const errors = [];
page.on('pageerror', e => errors.push(e.message));

async function addToCart(slug, times = 1) {
  for (let i = 0; i < times; i++) {
    await page.goto(`${base}/produkt/${slug}/`);
    await page.getByRole('button', { name: /dodaj do koszyka/i }).click();
    await page.waitForTimeout(1500);
  }
}
async function axeCount(label) {
  await page.addScriptTag({ path: axeSource });
  const v = await page.evaluate(async () => (await axe.run({ runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'] })).violations.map(x => `${x.id}: ${x.nodes[0].target.join(' ')}`));
  check(v.length === 0, `axe on ${label}: ${v.length ? v.join(' | ') : 0}`);
}
async function shippingOptions() {
  return (await page.locator('.wc-block-checkout__shipping-option .wc-block-components-radio-control__option').allInnerTexts()).map(t => t.replace(/\s+/g, ' ').trim());
}
async function chooseShipping(name) {
  await page.locator('.wc-block-checkout__shipping-option .wc-block-components-radio-control__option', { hasText: name }).click();
  await page.waitForTimeout(2000);
}

// 1. One product (59 zł): regular prices, locker first, hint shows what is missing.
await addToCart('olejek-na-koncowki');
await page.goto(`${base}/zamowienie/`);
await page.waitForSelector('.wc-block-checkout', { timeout: 20000 });
await page.waitForTimeout(3000);
const email = `parcel-${Date.now()}@example.com`;
await page.fill('#email', email);
for (const [f, v] of [['first_name', 'Anna'], ['last_name', 'Przykładowa'], ['address_1', 'ul. Przykładowa 1'], ['postcode', '00-001'], ['city', 'Warszawa']]) {
  const input = page.locator(`#shipping-${f}, #billing-${f}`).first();
  if (await input.count()) await input.fill(v);
}
// Rates come from the server after the address changes; wait for them (slower on the live server than locally).
let options = [];
for (let i = 0; i < 20 && options.length < 3; i++) {
  await page.waitForTimeout(500);
  options = await shippingOptions();
}
console.log('options:', options.join(' | '));
check(/^Paczkomat InPost 13,99/.test(options[0] ?? ''), 'locker is first and costs 13,99 zł');
check(options.some(o => /^Kurier 16,99/.test(o)), 'courier costs 16,99 zł');
const hint = (await page.locator('.lumi-free-delivery').first().innerText().catch(() => '')).trim();
check(/Brakuje 140,00 zł/.test(hint), `free delivery hint: "${hint}"`);

// 2. Locker chosen without a point: the order is refused.
await chooseShipping('Paczkomat InPost');
check(await page.locator('.lumi-parcel').waitFor({ timeout: 10000 }).then(() => true, () => false) && await page.locator('.lumi-parcel').count() === 1, 'picker appears for the locker');
await page.locator('.wc-block-components-checkout-place-order-button').click();
await page.waitForTimeout(3000);
const refused = (await page.locator('.lumi-parcel__error, .wc-block-components-notice-banner').allInnerTexts()).join(' ').replace(/\s+/g, ' ');
check(/Wybierz paczkomat/.test(refused) && !/order-received/.test(page.url()), `order without a point refused: "${refused.slice(0, 90)}"`);

// 3. Search, keyboard-friendly list, choose.
await page.fill('#lumi-parcel-q', '00-001');
await page.keyboard.press('Enter');
await page.waitForSelector('.lumi-parcel__option', { timeout: 10000 });
const found = await page.locator('.lumi-parcel__option').count();
check(found >= 3, `search by postcode lists ${found} lockers`);
await page.locator('.lumi-parcel__option').first().click();
const chosen = (await page.locator('.lumi-parcel__chosen').innerText()).trim();
check(/^Wybrany paczkomat: [A-Z]+\d+/.test(chosen), chosen);
const code = chosen.match(/: ([A-Z0-9]+),/)?.[1];
await page.screenshot({ path: `${out}/parcel-1-picker.png`, fullPage: true });
await axeCount('checkout with the picker');

// 4. Pay by test card and check the order page and the e-mail.
await page.locator('label[for="radio-control-wc-payment-method-options-stripe"]').click();
await page.waitForTimeout(2500);
for (const f of page.frames().filter(fr => fr.url().includes('js.stripe.com'))) {
  const number = f.locator('input[name="number"]');
  if (await number.count()) {
    await number.fill('4242424242424242');
    await f.locator('input[name="expiry"]').fill('12 / 34');
    await f.locator('input[name="cvc"]').fill('123');
  }
}
await page.locator('.wc-block-components-checkout-place-order-button').click();
await page.waitForURL(/order-received/, { timeout: 60000 }).catch(() => {});
check(/order-received/.test(page.url()), `paid, landed on ${new URL(page.url()).pathname}`);
await page.waitForTimeout(1500);
const orderPage = await page.locator('main').innerText();
check(orderPage.includes(`Paczkomat: ${code}`), `order page shows the locker ${code}`);
await page.screenshot({ path: `${out}/parcel-2-order.png`, fullPage: true });
await axeCount('order page');
let mail = null;
for (let i = 0; i < 15 && !mail; i++) {
  await page.waitForTimeout(2000);
  const list = await (await fetch(`${mailpit}/api/v1/search?query=${encodeURIComponent('to:' + email)}`)).json();
  if (list.messages?.length) mail = await (await fetch(`${mailpit}/api/v1/message/${list.messages[0].ID}`)).json();
}
check(Boolean(mail) && mail.HTML.includes(code), `customer e-mail names the locker ${code}`);

// 5. Free delivery from 199 zł (4 x 59 zł = 236 zł).
await addToCart('olejek-na-koncowki', 4);
await page.goto(`${base}/zamowienie/`);
await page.waitForSelector('.wc-block-checkout', { timeout: 20000 });
await page.waitForTimeout(3500);
const freeOptions = await shippingOptions();
console.log('options above 199 zł:', freeOptions.join(' | '));
check(freeOptions.filter(o => /^(Paczkomat InPost|Kurier) (BEZPŁATNIE|0,00)/.test(o)).length === 2, 'locker and courier are free from 199 zł');
const freeHint = (await page.locator('.lumi-free-delivery').first().innerText().catch(() => '')).trim();
check(/bezpłatna/.test(freeHint), `hint above the threshold: "${freeHint}"`);

check(errors.length === 0, errors.length ? 'JS errors: ' + errors.join(' | ') : 'no JS errors');
await browser.close();
console.log(failed ? `FAILED: ${failed}` : 'all checks passed');
process.exitCode = failed ? 1 : 0;
