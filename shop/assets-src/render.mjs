// Rasterises the illustrations from packshots.mjs into WebP images for WooCommerce (it does not accept SVG uploads).
// Usage: node render.mjs <baseUrl serving the repo root> [style]  -> ../plugins/lumi-shop/assets/products/<style>/<sku>.webp
// Needs Chrome and cwebp.
import { createRequire } from 'node:module';
import { mkdirSync, unlinkSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const require = createRequire(new URL('../tests/e2e/package.json', import.meta.url));
const { chromium } = require('playwright-core');
const base = process.argv[2] ?? 'http://127.0.0.1:8791';
const only = process.argv[3];
const out = fileURLToPath(new URL('../plugins/lumi-shop/assets/products/', import.meta.url));

const browser = await chromium.launch({ channel: 'chrome' });
const page = await browser.newPage({ viewport: { width: 800, height: 1000 } });
await page.goto(`${base}/shop/docs/packshots/render.html`);
await page.evaluate(() => document.fonts.ready);
const ids = await page.$$eval('body > div', els => els.map(e => e.id));
for (const id of ids) {
  const [style, sku] = id.split('--');
  if (only && style !== only) continue;
  mkdirSync(`${out}${style}`, { recursive: true });
  const png = `${out}${style}/${sku}.png`;
  await page.locator(`[id="${id}"]`).screenshot({ path: png });
  execFileSync('cwebp', ['-quiet', '-q', '82', png, '-o', `${out}${style}/${sku}.webp`]);
  unlinkSync(png);
}
await browser.close();
console.log(`rendered ${only ?? 'all styles'} to ${out}`);
