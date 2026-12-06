// Full test payment: product -> cart -> checkout -> Stripe test payment -> order received -> e-mail.
// Usage: node pay.mjs <card|blik> [baseUrl] [outDir]. Needs Stripe TEST keys in .env and scripts/stripe-listen.sh running.
import { chromium } from 'playwright-core';
import { createRequire } from 'node:module';
import { mkdirSync } from 'node:fs';

const require = createRequire(import.meta.url);
const axeSource = require.resolve('axe-core/axe.min.js');
const method = process.argv[2] ?? 'card';
const base = process.argv[3] ?? 'http://localhost:8081';
const out = process.argv[4] ?? 'shots';
const mailpit = process.env.MAILPIT ?? 'http://localhost:8026';
mkdirSync(out, { recursive: true });

const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, locale: 'pl-PL' });
const page = await ctx.newPage();
const errors = [];
page.on('pageerror', e => errors.push(e.message));
const step = msg => console.log(`[${method}] ${msg}`);

await page.goto(`${base}/produkt/olejek-na-koncowki/`);
await page.getByRole('button', { name: /dodaj do koszyka/i }).click();
await page.waitForTimeout(2000);
await page.goto(`${base}/zamowienie/`);
await page.waitForSelector('.wc-block-checkout', { timeout: 20000 });
await page.waitForTimeout(2500);

const email = `${method}-${Date.now()}@example.com`;
await page.fill('#email', email);
for (const [field, value] of [['first_name', 'Anna'], ['last_name', 'Przykładowa'], ['address_1', 'ul. Przykładowa 1'], ['postcode', '00-001'], ['city', 'Warszawa'], ['phone', '000000000']]) {
  const input = page.locator(`#shipping-${field}, #billing-${field}`).first();
  if (await input.count()) await input.fill(value);
}
await page.getByText('Kurier', { exact: false }).first().click();
await page.waitForTimeout(1500);

const options = (await page.locator('.wc-block-components-radio-control-accordion-option, .wc-block-checkout__payment-method .wc-block-components-radio-control__option').allInnerTexts()).map(t => t.replace(/\s+/g, ' ').trim());
step('payment options: ' + options.join(' | '));
// The radios are React-controlled and re-render while methods load: click the label (as a customer would) until it sticks.
const radioId = `radio-control-wc-payment-method-options-${method === 'blik' ? 'stripe_blik' : 'stripe'}`;
for (let i = 0; i < 5 && !(await page.locator(`#${radioId}`).isChecked()); i++) {
  await page.locator(`label[for="${radioId}"]`).click();
  await page.waitForTimeout(1500);
}
step(`${method} selected: ${await page.locator(`#${radioId}`).isChecked()}`);
await page.waitForTimeout(3000);

const frames = page.frames().filter(f => f.url().includes('js.stripe.com'));
step(`stripe frames: ${frames.length}`);
if (method === 'card') {
  let filled = false;
  for (const f of frames) {
    const number = f.locator('input[name="number"], input[autocomplete="cc-number"]');
    if (await number.count()) {
      await number.fill('4242424242424242');
      await f.locator('input[name="expiry"], input[autocomplete="cc-exp"]').fill('12 / 34');
      await f.locator('input[name="cvc"], input[autocomplete="cc-csc"]').fill('123');
      const country = f.locator('select[name="country"]');
      if (await country.count()) await country.selectOption('PL');
      filled = true;
    }
  }
  step('card fields filled: ' + filled);
} else {
  // Only fields inside the BLIK option: never type into a card field by accident.
  const panel = page.locator(`#${radioId}__content`);
  const inputs = await panel.locator('input').evaluateAll(els => els.map(e => `${e.name || e.id}:${e.type}`)).catch(() => []);
  const iframes = await panel.locator('iframe').count();
  step(`BLIK panel: inputs [${inputs.join(', ')}], iframes ${iframes}`);
  let filled = false;
  const own = panel.locator('input[type="text"], input[inputmode="numeric"], input:not([type])');
  if (await own.count()) { await own.first().fill('123456'); filled = true; }
  for (let i = 0; !filled && i < iframes; i++) {
    const code = panel.frameLocator('iframe').nth(i).locator('input');
    if (await code.count()) { await code.first().fill('123456'); filled = true; }
  }
  step('BLIK code filled: ' + filled);
}
await page.screenshot({ path: `${out}/${method}-1-checkout.png`, fullPage: true });

await page.locator('.wc-block-components-checkout-place-order-button').click();
await page.waitForURL(/order-received|zamowienie\/.+\d/, { timeout: 60000 }).catch(() => step('no redirect to the order page within 60 s'));
await page.waitForTimeout(2000);
step('landed on: ' + new URL(page.url()).pathname);
const notice = (await page.locator('.wc-block-components-notice-banner, .woocommerce-error').allInnerTexts()).join(' | ');
if (notice) step('notice: ' + notice.replace(/\s+/g, ' '));
await page.screenshot({ path: `${out}/${method}-2-result.png`, fullPage: true });
await page.addScriptTag({ path: axeSource }).catch(() => {});
const v = await page.evaluate(async () => typeof axe === 'undefined' ? [] : (await axe.run({ runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'] })).violations.map(x => x.id)).catch(() => ['(axe failed)']);
step('axe on result page: ' + (v.length ? v.join(', ') : '0'));

// BLIK is confirmed asynchronously (webhook), so the e-mail can take a few seconds.
let mails = { messages: [] };
for (let i = 0; i < 15 && !mails.messages?.length; i++) {
  await page.waitForTimeout(2000);
  mails = await (await fetch(`${mailpit}/api/v1/search?query=${encodeURIComponent('to:' + email)}`)).json();
}
step('e-mails to the customer: ' + (mails.messages ?? []).map(m => m.Subject).join(' | '));
step(errors.length ? 'JS errors: ' + errors.join(' | ') : 'no JS errors');
await browser.close();
