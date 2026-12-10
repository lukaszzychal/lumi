// Omnibus line and discount code in the browser: the reduced variation shows the lowest price of the 30 days
// before the reduction (grid and product page), a price change is recorded, and WITAJ10 works from 100 zł only.
// Usage: node promotions.mjs [baseUrl] [outDir]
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
const flat = s => s.replace(/\s+/g, ' ').replace(/ /g, ' ').trim();

const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
const page = await browser.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, locale: 'pl-PL' });
const errors = [];
page.on('pageerror', e => errors.push(e.message));

await page.goto(`${base}/sklep/#wszystkie`);
const grid = flat(await page.locator('.lumi-grid').innerText());
check(/250 ml: najniższa cena z 30 dni przed obniżką 45,00 zł/.test(grid), 'shop grid names the reduced variation and its 30-day lowest price');

await page.goto(`${base}/produkt/szampon-do-wlosow-farbowanych/`);
await page.waitForTimeout(800);
const radio250 = page.getByRole('radio', { name: '250 ml' });
if (await radio250.count()) await radio250.check();
await page.waitForTimeout(600);
const price = flat(await page.locator('.wp-block-woocommerce-product-price').first().innerText());
check(/41,65/.test(price) && /Najniższa cena z 30 dni przed obniżką: 45,00 zł/.test(price), `product page, 250 ml: "${price.slice(0, 110)}"`);
await page.getByRole('radio', { name: '500 ml' }).check().catch(() => {});
await page.waitForTimeout(600);
const price500 = flat(await page.locator('.wp-block-woocommerce-product-price').first().innerText());
check(/79,00/.test(price500) && !/Najniższa/.test(price500), `500 ml is not reduced, no line: "${price500.slice(0, 60)}"`);
await page.addScriptTag({ path: axeSource });
const v = await page.evaluate(async () => (await axe.run({ runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'] })).violations.map(x => x.id));
check(v.length === 0, `axe on the product page: ${v.join(', ') || 0}`);

// Discount code: refused under 100 zł, accepted from 100 zł.
const add = async (slug, times = 1) => {
  for (let i = 0; i < times; i++) {
    await page.goto(`${base}/produkt/${slug}/`);
    await page.getByRole('button', { name: /dodaj do koszyka/i }).click();
    await page.waitForTimeout(1500);
  }
};
await add('matowa-pasta-do-wlosow');
const coupon = async () => {
  await page.goto(`${base}/koszyk/`);
  await page.waitForSelector('.wc-block-cart-items');
  await page.waitForTimeout(1500);
  await page.getByRole('button', { name: /dodaj kupony|kupon/i }).first().click();
  await page.locator('#wc-block-components-totals-coupon__input-coupon, input[id*="coupon"]').first().fill('WITAJ10');
  await page.getByRole('button', { name: 'Zastosuj' }).click();
  await page.waitForTimeout(2500);
  return flat(await page.locator('.wp-block-woocommerce-cart').innerText());
};
const small = await coupon();
check(/100/.test(small) && !/WITAJ10.*-?4,50/i.test(small) && /minimaln|100,00/i.test(small), `under 100 zł the code is refused: "${(small.match(/[^.]*minimaln[^.]*/i) ?? [''])[0].slice(0, 90)}"`);
await add('maska-z-keratyna-i-lipidami');
const big = await coupon();
check(/witaj10/i.test(big) && /-?11,40/.test(big), `from 100 zł the code takes 10% (45 + 69 = 114 zł → 11,40 zł): ${/witaj10/i.test(big)}`);
await page.screenshot({ path: `${out}/coupon.png`, fullPage: true });

check(errors.length === 0, errors.length ? 'JS errors: ' + errors.join(' | ') : 'no JS errors');
await browser.close();
console.log(failed ? `FAILED: ${failed}` : 'all checks passed');
process.exitCode = failed ? 1 : 0;
