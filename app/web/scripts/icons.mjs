// Renders the PWA icons from the Lumi mark (public/favicon.svg, same as A2) with Playwright's Chromium.
// Run once after changing the mark: node scripts/icons.mjs. The PNGs are committed.
import { readFileSync } from 'node:fs'
import { chromium } from '@playwright/test'

const svg = readFileSync(new URL('../public/favicon.svg', import.meta.url), 'utf8')
const out = (name) => new URL(`../public/icons/${name}`, import.meta.url).pathname
// Maskable icons need the mark inside the central 80% safe zone, on the brand background.
const page = (size, maskable) => `<html><body style="margin:0;background:${maskable ? '#9e4f2a' : 'transparent'}">
<div style="width:${size}px;height:${size}px;display:grid;place-items:center">
<div style="width:${maskable ? size * 0.8 : size}px;height:${maskable ? size * 0.8 : size}px">${svg.replace('<svg ', '<svg width="100%" height="100%" ')}</div></div></body></html>`

const browser = await chromium.launch()
const context = await browser.newContext({ deviceScaleFactor: 1 })
for (const [name, size, maskable] of [['icon-192.png', 192, false], ['icon-512.png', 512, false], ['icon-maskable-512.png', 512, true], ['apple-touch-icon-180.png', 180, true], ['badge-96.png', 96, false]]) {
  const p = await context.newPage()
  await p.setViewportSize({ width: size, height: size })
  await p.setContent(page(size, maskable))
  await p.screenshot({ path: out(name), omitBackground: !maskable })
  await p.close()
}
await browser.close()
console.log('icons written to public/icons')
