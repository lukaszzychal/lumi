// axe-core (WCAG 2.2 AA) on every shop page at 320, 390 and 1440 px, cart and checkout with a product in the cart.
// Also checks horizontal overflow (reflow at 320 px). Usage: node a11y-all.mjs [baseUrl] [report.json]
import { chromium } from 'playwright-core';
import { createRequire } from 'node:module';
import { writeFileSync } from 'node:fs';

const require = createRequire(import.meta.url);
const axeSource = require.resolve('axe-core/axe.min.js');
const base = process.argv[2] ?? 'http://localhost:8081';
const report = process.argv[3];
const pages = ['/', '/sklep/', '/produkt/matowa-pasta-do-wlosow/', '/produkt/szampon-do-wlosow-farbowanych/', '/karta-podarunkowa/',
  '/odstapienie/', '/regulamin/', '/dostawa-i-zwroty/', '/polityka-prywatnosci/', '/rezerwacja/', '/koszyk/', '/zamowienie/'];
const widths = [320, 390, 1440];
const results = [];
let failed = 0;

const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
for (const width of widths) {
  const page = await browser.newPage({ viewport: { width, height: 900 }, locale: 'pl-PL' });
  // A product in the cart, so the cart and checkout show their real content.
  await page.goto(`${base}/produkt/matowa-pasta-do-wlosow/`);
  await page.getByRole('button', { name: /dodaj do koszyka/i }).click();
  await page.waitForTimeout(1500);
  for (const path of pages) {
    await page.goto(`${base}${path}`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(path.match(/koszyk|zamowienie/) ? 2500 : 500);
    await page.addScriptTag({ path: axeSource });
    const violations = await page.evaluate(async () => (await axe.run({ runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] }))
      .violations.map(v => ({ id: v.id, nodes: v.nodes.map(n => n.target.join(' ')).slice(0, 3) })));
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    results.push({ width, path, violations, overflow });
    const ok = violations.length === 0 && overflow <= 0;
    if (!ok) failed++;
    console.log(`${ok ? 'ok  ' : 'FAIL'} ${String(width).padStart(4)} ${path}${violations.length ? ' axe: ' + violations.map(v => `${v.id} (${v.nodes.join(', ')})`).join('; ') : ''}${overflow > 0 ? ` overflow ${overflow}px` : ''}`);
  }
  await page.close();
}
await browser.close();
if (report) writeFileSync(report, JSON.stringify({ date: new Date().toISOString(), base, results }, null, 2));
console.log(failed ? `FAILED: ${failed} of ${results.length}` : `all ${results.length} checks passed`);
process.exitCode = failed ? 1 : 0;
