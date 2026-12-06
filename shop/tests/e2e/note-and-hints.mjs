// The note switches in place (select and side links), the select keeps its position, test-mode hints are Polish
// with examples, and the confirmation page says whether a BLIK payment is confirmed.
// Usage: node note-and-hints.mjs [baseUrl] [outDir]. Needs Stripe TEST keys and scripts/stripe-listen.sh.
import { chromium } from 'playwright-core';
import { mkdirSync } from 'node:fs';

const base = process.argv[2] ?? 'http://localhost:8081';
const out = process.argv[3] ?? 'shots';
mkdirSync(out, { recursive: true });
let failed = 0;
const check = (ok, msg) => { console.log(`${ok ? 'ok  ' : 'FAIL'} ${msg}`); if (!ok) failed++; };
const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
const errors = [];

for (const [label, viewport] of [['desktop', { width: 1440, height: 900 }], ['mobile', { width: 390, height: 844 }]]) {
  const page = await browser.newPage({ viewport });
  page.on('pageerror', e => errors.push(e.message));
  await page.goto(`${base}/sklep/`);
  await page.waitForTimeout(500);
  check(!(await page.getByRole('button', { name: 'Pokaż kartkę' }).isVisible()), `${label}: no "Pokaż kartkę" button with JavaScript`);
  const before = await page.locator('#lumi-visit').boundingBox();
  for (const visit of ['manicure', 'odbudowa', 'strzyzenie-meskie', 'balayage']) {
    await page.selectOption('#lumi-visit', visit);
    await page.waitForTimeout(200);
    const box = await page.locator('#lumi-visit').boundingBox();
    const visible = await page.locator('.lumi-note-sheet:not([hidden])').getAttribute('data-note');
    check(visible === visit, `${label}: choosing ${visit} shows its sheet at once (${visible})`);
    check(Math.abs(box.y - before.y) < 1 && Math.abs(box.x - before.x) < 1, `${label}: select stays in place (x ${Math.round(box.x)}, y ${Math.round(box.y)})`);
  }
  await page.selectOption('#lumi-visit', 'manicure');
  const rows = (await page.locator('.lumi-note-sheet:not([hidden]) .lumi-note-row h3').allInnerTexts()).join(' | ');
  check(rows === 'Olejek do skórek z pestek moreli', `${label}: manicure sheet lists ${rows}`);
  check(new URL(page.url()).searchParams.get('wizyta') === 'manicure', `${label}: address follows the choice`);
  check(/Kartka po manicure/.test(await page.locator('[data-lumi-note-status]').innerText()), `${label}: screen readers hear the change`);
  if (label === 'desktop') {
    await page.locator('.lumi-note-others a', { hasText: 'Po odbudowie' }).click();
    await page.waitForTimeout(200);
    check(await page.locator('#lumi-visit').inputValue() === 'odbudowa', 'desktop: side link switches the sheet without reload');
    await page.screenshot({ path: `${out}/note-desktop.png` });
  } else {
    await page.screenshot({ path: `${out}/note-mobile.png` });
  }
  await page.close();
}

// Checkout hints and BLIK confirmation.
const page = await browser.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
page.on('pageerror', e => errors.push(e.message));
await page.goto(`${base}/produkt/olejek-na-koncowki/`);
await page.getByRole('button', { name: /dodaj do koszyka/i }).click();
await page.waitForTimeout(1500);
await page.goto(`${base}/zamowienie/`);
await page.waitForSelector('.wc-block-checkout', { timeout: 20000 });
await page.waitForTimeout(3500);
const card = (await page.locator('#radio-control-wc-payment-method-options-stripe__content').innerText()).replace(/\s+/g, ' ');
check(/12\/34/.test(card) && /np\. 123\b/.test(card), `card hint: "${card.slice(0, 120)}"`);
check(/Tryb testowy/.test(await page.locator('.wc-block-checkout__payment-method').innerText()), 'badge says "Tryb testowy"');
const email = `hints-${Date.now()}@example.com`;
await page.fill('#email', email);
for (const [f, v] of [['first_name', 'Anna'], ['last_name', 'Test'], ['address_1', 'ul. Przykładowa 1'], ['postcode', '00-001'], ['city', 'Warszawa']]) {
  const input = page.locator(`#shipping-${f}, #billing-${f}`).first();
  if (await input.count()) await input.fill(v);
}
await page.locator('.wc-block-checkout__shipping-option .wc-block-components-radio-control__option', { hasText: 'Kurier' }).click();
await page.waitForTimeout(1500);
const blikId = 'radio-control-wc-payment-method-options-stripe_blik';
for (let i = 0; i < 5 && !(await page.locator(`#${blikId}`).isChecked()); i++) {
  await page.locator(`label[for="${blikId}"]`).click();
  await page.waitForTimeout(1500);
}
const blik = (await page.locator(`#${blikId}__content`).innerText()).replace(/\s+/g, ' ');
check(/123456/.test(blik), `BLIK hint: "${blik.slice(0, 120)}"`);
await page.locator(`#${blikId}__content input[type="text"]`).first().fill('123456');
await page.screenshot({ path: `${out}/hints-checkout.png`, fullPage: true });
await page.locator('.wc-block-components-checkout-place-order-button').click();
await page.waitForURL(/order-received/, { timeout: 60000 }).catch(() => {});
// BLIK in test mode is confirmed by Stripe after a few seconds, through the webhook.
let state = '';
for (let i = 0; i < 12 && !/potwierdzona/.test(state); i++) {
  await page.waitForTimeout(2500);
  await page.reload();
  state = (await page.locator('.lumi-payment-state').innerText().catch(() => '')).trim();
}
check(/BLIK\) jest potwierdzona/.test(state), `confirmation page: "${state}"`);
const noKey = new URL(page.url());
noKey.searchParams.delete('key');
await page.goto(noKey.toString());
check(await page.locator('.lumi-payment-state').count() === 0, 'without the order key the state is not shown');

check(errors.length === 0, errors.length ? 'JS errors: ' + errors.join(' | ') : 'no JS errors');
await browser.close();
console.log(failed ? `FAILED: ${failed}` : 'all checks passed');
process.exitCode = failed ? 1 : 0;
