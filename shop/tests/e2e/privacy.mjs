// The demo promises no cookies and no third-party requests before checkout. Fails if any page breaks that.
// Usage: node privacy.mjs [baseUrl]
import { chromium } from 'playwright-core';

const base = process.argv[2] ?? 'http://localhost:8081';
const pages = ['/', '/sklep/', '/produkt/maska-z-keratyna-i-lipidami/', '/produkt/szampon-do-wlosow-farbowanych/', '/rezerwacja/'];
const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
let failed = 0;
for (const path of pages) {
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  const external = new Set();
  page.on('request', r => { const host = new URL(r.url()).host; if (host !== new URL(base).host) external.add(host); });
  await page.goto(base + path);
  await page.waitForTimeout(3000);
  const cookies = (await ctx.cookies()).map(c => c.name);
  const ok = external.size === 0 && cookies.length === 0;
  if (!ok) failed++;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${path} | external: ${[...external].join(', ') || 'none'} | cookies: ${cookies.join(', ') || 'none'}`);
  await ctx.close();
}
await browser.close();
process.exitCode = failed ? 1 : 0;
