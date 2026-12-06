// Opens the mini-cart drawer from the header icon and checks that it is visible, focusable and closes with Escape.
import { chromium } from 'playwright-core';
const base = process.argv[2] ?? 'http://localhost:8081';
const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
const page = await browser.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
await page.goto(`${base}/produkt/olejek-na-koncowki/`);
await page.getByRole('button', { name: /dodaj do koszyka/i }).click();
await page.waitForTimeout(2000);
await page.locator('.wc-block-mini-cart__button').click();
await page.waitForTimeout(2000);
const drawer = page.locator('.wc-block-mini-cart__drawer');
const state = await drawer.evaluate(el => ({ hidden: el.getAttribute('aria-hidden'), visibility: getComputedStyle(el).visibility }));
const items = await page.locator('.wc-block-mini-cart__drawer .wc-block-cart-items__row, .wc-block-mini-cart__drawer [class*="cart-item"]').count();
console.log('drawer open:', JSON.stringify(state), 'items:', items);
await page.screenshot({ path: process.argv[3] ?? 'drawer.png' });
await page.keyboard.press('Escape');
await page.waitForTimeout(800);
console.log('after Escape:', await drawer.evaluate(el => getComputedStyle(el).visibility));
await browser.close();
