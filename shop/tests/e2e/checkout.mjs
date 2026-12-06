// Browser check of the shop path: product variant -> cart -> checkout (-> test payment when Stripe test keys are set).
// Usage: node checkout.mjs [baseUrl] [outDir] [--pay blik|card]
// Needs Chrome and `npm install` in this folder. Reports axe violations for every visited state.
import { chromium } from 'playwright-core';
import { createRequire } from 'node:module';
import { mkdirSync } from 'node:fs';

const require = createRequire(import.meta.url);
const axeSource = require.resolve('axe-core/axe.min.js');
const base = process.argv[2] ?? 'http://localhost:8081';
const out = process.argv[3] ?? 'shots';
const payIndex = process.argv.indexOf('--pay');
const pay = payIndex > 0 ? process.argv[payIndex + 1] : null;
mkdirSync(out, { recursive: true });

const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, locale: 'pl-PL' });
const page = await ctx.newPage();
const problems = [];
page.on('pageerror', e => problems.push('JS: ' + e.message));
page.on('console', m => { if (m.type() === 'error') problems.push('console: ' + m.text().slice(0, 200)); });

async function check(name) {
  await page.waitForTimeout(800);
  await page.screenshot({ path: `${out}/${name}.png`, fullPage: true });
  await page.addScriptTag({ path: axeSource });
  const v = await page.evaluate(async () => (await axe.run({ runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] })).violations
    .map(x => `${x.id} (${x.impact}) x${x.nodes.length}: ${x.nodes[0].target.join(' ')}`));
  const wide = await page.evaluate(() => document.documentElement.scrollWidth > innerWidth);
  console.log(`${name}: axe ${v.length}${wide ? ', HORIZONTAL SCROLL' : ''}`);
  v.forEach(x => console.log('  ' + x));
}

await page.goto(`${base}/produkt/szampon-do-wlosow-farbowanych/`);
await check('01-product');
// Variation selector block (Interactivity API, no eval): pills are radio inputs, a dropdown is a select.
const pill = page.getByRole('radio', { name: '500 ml' });
if (await pill.count()) { await pill.check(); } else { await page.selectOption('select[name="attribute_pojemnosc"], .wp-block-woocommerce-add-to-cart-with-options select', { label: '500 ml' }); }
await page.waitForTimeout(600);
const shownPrice = (await page.locator('.wp-block-woocommerce-product-price').first().innerText()).replace(/\s+/g, ' ');
console.log('price after choosing 500 ml:', shownPrice);
await page.getByRole('button', { name: /dodaj do koszyka/i }).click();
await page.waitForTimeout(2500);
console.log('JS problems after add to cart:', problems.length ? problems.join(' | ') : 'none');

await page.goto(`${base}/koszyk/`);
await page.waitForSelector('.wc-block-cart-items', { timeout: 15000 });
await page.waitForFunction(() => !document.querySelector('.wc-block-components-skeleton__element'), null, { timeout: 15000 }).catch(() => console.log('cart: still loading after 15 s'));
await check('02-cart');

await page.goto(`${base}/zamowienie/`);
await page.waitForSelector('.wc-block-checkout', { timeout: 20000 });
await page.waitForTimeout(2500);
const methods = await page.locator('.wc-block-components-radio-control__option, .wc-block-components-radio-control-accordion-option').allInnerTexts();
console.log('options on checkout:', methods.map(t => t.replace(/\s+/g, ' ').trim()).join(' | ') || '(none)');
const noPayment = await page.getByText(/nie ma dostępnych metod płatności|no payment methods/i).count();
console.log('no-payment notice:', noPayment > 0);
await check('03-checkout');

if (pay) {
  await page.fill('#email', 'anna@example.com');
  await page.fill('#billing-first_name, #shipping-first_name', 'Anna');
  await page.fill('#billing-last_name, #shipping-last_name', 'Przykładowa');
  await page.fill('#billing-address_1, #shipping-address_1', 'ul. Przykładowa 1');
  await page.fill('#billing-postcode, #shipping-postcode', '00-001');
  await page.fill('#billing-city, #shipping-city', 'Warszawa');
  await page.fill('#billing-phone, #shipping-phone', '000000000');
  console.log('payment method to test:', pay);
}

console.log(problems.length ? 'problems:\n  ' + problems.join('\n  ') : 'no JS errors');
await browser.close();
