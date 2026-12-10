// Gift card purchase end to end: form errors, card in the cart with its recipient, test card payment, the code e-mail
// to the recipient, and no way around the form. Usage: node gift-card.mjs [baseUrl] [outDir]
// Needs Stripe TEST keys in .env and scripts/stripe-listen.sh running. Prints the code it received (for slice 4b).
import { chromium } from 'playwright-core';
import { createRequire } from 'node:module';
import { mkdirSync } from 'node:fs';

const require = createRequire(import.meta.url);
const axeSource = require.resolve('axe-core/axe.min.js');
const base = process.argv[2] ?? 'http://localhost:8081';
const out = process.argv[3] ?? 'shots';
const mailpit = process.env.MAILPIT ?? 'http://localhost:8026';
mkdirSync(out, { recursive: true });
let failed = 0;
const check = (ok, msg) => { console.log(`${ok ? 'ok  ' : 'FAIL'} ${msg}`); if (!ok) failed++; };
const axeOn = async (page, label) => {
  await page.addScriptTag({ path: axeSource });
  const v = await page.evaluate(async () => (await axe.run({ runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'] })).violations.map(x => `${x.id}: ${x.nodes[0].target.join(' ')}`));
  check(v.length === 0, `axe on ${label}: ${v.join(' | ') || 0}`);
};

const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
const page = await browser.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, locale: 'pl-PL' });
const errors = [];
page.on('pageerror', e => errors.push(e.message));

// 1. Empty form: errors next to the fields, nothing in the cart.
await page.goto(`${base}/karta-podarunkowa/`);
await axeOn(page, 'gift card page');
await page.getByRole('button', { name: 'Dodaj do koszyka' }).click();
await page.waitForLoadState('load');
check(await page.locator('#lumi-gift-email[aria-invalid="true"]').count() === 1, 'missing e-mail is marked on its field');
check(/Wpisz, dla kogo/.test(await page.locator('#lumi-gift-name-e').innerText()), 'missing name explained');
await axeOn(page, 'gift card page with errors');
await page.screenshot({ path: `${out}/gift-errors.png`, fullPage: true });

// 1b. Name filled, e-mail wrong (the author's case): the form comes back with the error, not "page not found".
await page.fill('#lumi-gift-name', 'Ola');
await page.fill('#lumi-gift-email', 'ola@example');
const resp = await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: 'Dodaj do koszyka' }).click()]).then(([r]) => r);
check(resp?.status() === 200 && await page.locator('#lumi-gift-email[aria-invalid="true"]').count() === 1, `filled name with a wrong e-mail shows the form again (${resp?.status()}), not a 404`);
check(await page.locator('#lumi-gift-name').inputValue() === 'Ola', 'what was typed is kept');

// 2. Valid card: it lands in the cart with who it is for.
const recipient = `ola-${Date.now()}@example.com`;
await page.locator('label', { hasText: '300 zł' }).click();
await page.fill('#lumi-gift-email', recipient);
await page.fill('#lumi-gift-name', 'Ola');
await page.fill('#lumi-gift-message', 'Na nową fryzurę. Anna');
await page.getByRole('button', { name: 'Dodaj do koszyka' }).click();
await page.waitForURL(/koszyk/);
await page.waitForSelector('.wc-block-cart-items');
await page.waitForTimeout(2000);
const cart = (await page.locator('.wc-block-cart-items').innerText()).replace(/\s+/g, ' ');
check(/Karta na usługi/.test(cart) && /300/.test(cart) && cart.includes(`Ola (${recipient})`), `cart shows the card for Ola: "${cart.slice(0, 110)}"`);

// 3. Pay by test card. The card is virtual, so delivery is not needed.
await page.goto(`${base}/zamowienie/`);
await page.waitForSelector('.wc-block-checkout', { timeout: 20000 });
await page.waitForTimeout(3500);
await page.fill('#email', `anna-${Date.now()}@example.com`);
for (const [f, v] of [['first_name', 'Anna'], ['last_name', 'Test'], ['address_1', 'ul. Przykładowa 1'], ['postcode', '00-001'], ['city', 'Warszawa']]) {
  const input = page.locator(`#billing-${f}, #shipping-${f}`).first();
  if (await input.count() && await input.isVisible()) await input.fill(v);
}
check(await page.locator('.wc-block-checkout__shipping-option').count() === 0, 'no delivery step for a gift card only');
await page.locator('label[for="radio-control-wc-payment-method-options-stripe"]').click();
await page.waitForTimeout(2500);
for (const f of page.frames().filter(fr => fr.url().includes('js.stripe.com'))) {
  const number = f.locator('input[name="number"]');
  if (await number.count()) {
    await number.fill('4242424242424242');
    await f.locator('input[name="expiry"]').fill('12 / 34');
    await f.locator('input[name="cvc"]').fill('123');
  }
}
await page.locator('.wc-block-components-checkout-place-order-button').click();
await page.waitForURL(/order-received/, { timeout: 60000 }).catch(() => {});
check(/order-received/.test(page.url()), `paid, ${new URL(page.url()).pathname}`);

// 4. The recipient gets the code.
// Locally the test mailbox (Mailpit) is open; on the public demo only the order page's demo mail preview is.
let mail = null;
const mailboxOpen = await fetch(`${mailpit}/api/v1/info`).then(r => r.ok, () => false);
for (let i = 0; mailboxOpen && i < 15 && !mail; i++) {
  await page.waitForTimeout(2000);
  const list = await (await fetch(`${mailpit}/api/v1/search?query=${encodeURIComponent('to:' + recipient)}`)).json();
  if (list.messages?.length) mail = await (await fetch(`${mailpit}/api/v1/message/${list.messages[0].ID}`)).json();
}
// Demo only (lumi_mail_preview): the order page shows the e-mail, because visitors cannot open the test mailbox.
await page.waitForTimeout(mailboxOpen ? 0 : 3000);
await page.reload();
const preview = await page.locator('.lumi-demo-mail').innerText().catch(() => '');
const codePattern = /LUMI-[0-9A-Z]{4}-[0-9A-Z]{4}-[0-9A-Z]{4}-[0-9A-Z]{4}/;
const code = (mail?.HTML ?? preview).match(codePattern)?.[0];
if (mailboxOpen) {
  check(Boolean(code) && /300 zł|300 zł/.test(mail.Subject), `recipient e-mail "${mail?.Subject}" with code ${code ? code.slice(0, 9) + '…' : 'none'}`);
  check(Boolean(mail) && mail.HTML.includes('Na nową fryzurę. Anna'), 'the message from the buyer is in the e-mail');
} else {
  console.log('skip mailbox checks: the test mailbox is not reachable (public demo)');
}
check(Boolean(code) && preview.includes(code) && preview.includes('Na nową fryzurę. Anna'), `the order confirmation shows the e-mailed code and message (demo mail preview): ${code ? code.slice(0, 9) + '…' : 'none'}`)
console.log(`CODE ${code ?? ''}`);
console.log(`ORDER ${new URL(page.url()).pathname.match(/order-received\/(\d+)/)?.[1] ?? ''}`);

// 5. No way around the form: Store API refuses the card without a recipient.
const r1 = await fetch(`${base}/wp-json/wc/store/v1/cart`);
const nonce = r1.headers.get('Nonce');
const cookie = (r1.headers.getSetCookie?.() ?? []).map(c => c.split(';')[0]).join('; ');
const products = await (await fetch(`${base}/wp-json/wc/store/v1/products?sku=LUMI-GIFT`)).json();
// A complete request (a real variation with its attribute), so only our rule can stop it.
const variationId = products[0]?.variations?.find(v => v.attributes?.some(a => /300/.test(a.value)))?.id;
const direct = await fetch(`${base}/wp-json/wc/store/v1/cart/add-item`, { method: 'POST', headers: { 'Content-Type': 'application/json', Nonce: nonce, Cookie: cookie }, body: JSON.stringify({ id: variationId ?? 0, quantity: 1, variation: [{ attribute: 'Wartość', value: '300 zł' }] }) });
const body = await direct.json();
// WooCommerce may wrap our refusal in its own error code; the message is what matters.
check(direct.status === 400 && /kupisz na stronie/.test(body.message ?? ''), `Store API add without the form (variation ${variationId}): ${direct.status} "${body.message}"`);

check(errors.length === 0, errors.length ? 'JS errors: ' + errors.join(' | ') : 'no JS errors');
await browser.close();
console.log(failed ? `FAILED: ${failed}` : 'all checks passed');
process.exitCode = failed ? 1 : 0;
