// Checks the header cart badge and the back link on a product page (mobile and desktop).
// Usage: node header-cart.mjs [baseUrl] [outDir]
import { chromium } from 'playwright-core';
import { createRequire } from 'node:module';
import { mkdirSync } from 'node:fs';

const require = createRequire(import.meta.url);
const axeSource = require.resolve('axe-core/axe.min.js');
const base = process.argv[2] ?? 'http://localhost:8081';
const out = process.argv[3] ?? 'shots';
mkdirSync(out, { recursive: true });
const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
let failed = 0;

for (const [label, viewport, mobile] of [['mobile', { width: 390, height: 844 }, true], ['desktop', { width: 1440, height: 900 }, false]]) {
  const ctx = await browser.newContext({ viewport, isMobile: mobile, hasTouch: mobile, locale: 'pl-PL' });
  const page = await ctx.newPage();
  const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  const badge = async () => (await page.locator('.wc-block-mini-cart__button').getAttribute('aria-label')) ?? '(no button)';

  await page.goto(`${base}/produkt/maska-z-keratyna-i-lipidami/`);
  await page.waitForTimeout(800);
  console.log(`${label} before: ${await badge()}`);
  await page.getByRole('button', { name: /dodaj do koszyka/i }).click();
  await page.waitForTimeout(2500);
  const after = await badge();
  console.log(`${label} after adding 1: ${after}`);
  if (!/: 1\b/.test(after)) { failed++; console.log('  FAIL: badge did not change to 1'); }
  await page.screenshot({ path: `${out}/product-${label}.png` });

  const back = page.getByRole('link', { name: 'Wszystkie kosmetyki' });
  const box = await back.boundingBox();
  console.log(`${label} back link: ${box ? `${Math.round(box.width)}x${Math.round(box.height)} at y=${Math.round(box.y)}` : 'MISSING'}`);
  if (!box || box.height < 44) { failed++; console.log('  FAIL: back link missing or below 44 px'); }

  await page.addScriptTag({ path: axeSource });
  const v = await page.evaluate(async () => (await axe.run({ runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'] })).violations.map(x => `${x.id} x${x.nodes.length}: ${x.nodes[0].target.join(' ')}`));
  console.log(`${label} axe: ${v.length}`); v.forEach(x => console.log('  ' + x)); failed += v.length;

  await back.click();
  await page.waitForLoadState('load');
  console.log(`${label} back link goes to: ${new URL(page.url()).pathname}; badge there: ${await badge()}`);
  await page.screenshot({ path: `${out}/shop-${label}.png` });
  if (errors.length) { failed++; console.log('  JS errors: ' + errors.join(' | ')); }
  await ctx.close();
}
await browser.close();
console.log(failed ? `FAILED: ${failed}` : 'all checks passed');
process.exitCode = failed ? 1 : 0;
