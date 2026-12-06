// "After the visit" note and set discount in the browser: choose a visit without JavaScript, add the whole set,
// see the discount line in the cart, a shared product counted once, and the free delivery hint after the discount.
// Usage: node sets.mjs [baseUrl] [outDir]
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
const text = async (page, sel) => (await page.locator(sel).allInnerTexts()).join(' | ').replace(/\s+/g, ' ').trim();

const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });

// 1. Without JavaScript: the note still switches visits and adds a set.
{
  const ctx = await browser.newContext({ javaScriptEnabled: false, viewport: { width: 390, height: 844 }, locale: 'pl-PL' });
  const page = await ctx.newPage();
  await page.goto(`${base}/sklep/`);
  check((await page.locator('#lumi-visit').inputValue()) === 'balayage', 'first visit is balayage');
  await page.selectOption('#lumi-visit', 'odbudowa');
  await page.getByRole('button', { name: 'Pokaż kartkę' }).click();
  await page.waitForLoadState('load');
  check(new URL(page.url()).searchParams.get('wizyta') === 'odbudowa', 'visit chosen through the address (no JS)');
  const rows = await text(page, '.lumi-note-sheet:not([hidden]) .lumi-note-row h3');
  check(rows === 'Maska z keratyną i lipidami | Olejek na końcówki', `note lists: ${rows}`);
  check(/Poleca Jakub/.test(await text(page, '.lumi-note-sheet:not([hidden]) .lumi-note-sign')), 'signed by Jakub');
  await page.getByRole('button', { name: 'Dodaj zestaw' }).click();
  await page.waitForLoadState('load');
  check(new URL(page.url()).pathname === '/koszyk/', `set added, now on ${new URL(page.url()).pathname}`);
  await ctx.close();
}

// 2. With JavaScript: balayage set in the cart, discount line and the free delivery hint.
const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, locale: 'pl-PL' });
const page = await ctx.newPage();
const errors = [];
page.on('pageerror', e => errors.push(e.message));
await page.goto(`${base}/sklep/`);
await page.addScriptTag({ path: axeSource });
const v = await page.evaluate(async () => (await axe.run({ runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'] })).violations.map(x => x.id));
check(v.length === 0, `axe on the shop page: ${v.join(', ') || 0}`);
await page.getByRole('button', { name: 'Dodaj zestaw' }).click();
await page.waitForURL(/koszyk/);
await page.waitForSelector('.wc-block-cart-items');
await page.waitForFunction(() => !document.querySelector('.wc-block-components-skeleton__element'), null, { timeout: 15000 }).catch(() => {});
await page.waitForTimeout(1500);
const totals = await text(page, '.wc-block-components-totals-wrapper');
console.log('cart totals:', totals);
check(/Zestaw po balayage \(−10%\)\s*-?−?16,90/.test(totals.replace(/\s+/g, ' ')), 'discount line −16,90 zł');
check(/166,09/.test(totals), 'cart total 166,09 zł (set 152,10 + parcel locker 13,99)');
const hint = await text(page, '.lumi-free-delivery');
check(/Brakuje 46,90 zł/.test(hint), `hint counts the discount: "${hint}"`);
await page.screenshot({ path: `${out}/sets-cart.png`, fullPage: true });

// 3. Add the "after reconstruction" set: one oil is shared, so only the more valuable set applies.
await page.goto(`${base}/sklep/?wizyta=odbudowa`);
const form = page.locator('.lumi-note-sheet:not([hidden]) .lumi-note-total');
await form.getByRole('button', { name: 'Dodaj zestaw' }).click();
await page.waitForURL(/koszyk/);
await page.waitForTimeout(3000);
const both = await text(page, '.wc-block-components-totals-wrapper');
console.log('cart totals with both sets:', both);
check(/Zestaw po balayage/.test(both) && /Zestaw po odbudowie/.test(both), 'two oils: both sets apply');
// Remove one oil: only one set can use it.
const oilRow = page.locator('.wc-block-cart-items__row', { hasText: 'Olejek na końcówki' });
await oilRow.getByRole('button', { name: /zmniejsz|reduce/i }).click();
await page.waitForTimeout(3000);
const one = await text(page, '.wc-block-components-totals-wrapper');
console.log('cart totals with one oil:', one);
check(/Zestaw po balayage/.test(one) && !/Zestaw po odbudowie/.test(one), 'one oil: only the balayage set (worth more) applies');

check(errors.length === 0, errors.length ? 'JS errors: ' + errors.join(' | ') : 'no JS errors');
await browser.close();
console.log(failed ? `FAILED: ${failed}` : 'all checks passed');
process.exitCode = failed ? 1 : 0;
