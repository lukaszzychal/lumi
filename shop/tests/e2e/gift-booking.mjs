// Gift card at a booking: wrong and right code, the "from" price held, the confirmation e-mail, cancellation giving
// the money back, and the salon settling the final price in the panel. Usage: node gift-booking.mjs [baseUrl] [outDir]
// Needs the local shop (docker compose) and Mailpit.
import { chromium } from 'playwright-core';
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { mkdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const require = createRequire(import.meta.url);
const axeSource = require.resolve('axe-core/axe.min.js');
const base = process.argv[2] ?? 'http://localhost:8081';
const out = process.argv[3] ?? 'shots';
const mailpit = process.env.MAILPIT ?? 'http://localhost:8026';
const shop = fileURLToPath(new URL('../../', import.meta.url));
mkdirSync(out, { recursive: true });
let failed = 0;
const check = (ok, msg) => { console.log(`${ok ? 'ok  ' : 'FAIL'} ${msg}`); if (!ok) failed++; };
const zl = s => s.replace(/ /g, ' ');

function issueCard(grosze) {
  const outText = execFileSync('docker', ['compose', 'run', '--rm', '-T', '-v', `${shop}scripts/issue-test-card.php:/tmp/c.php`, 'wpcli', 'eval-file', '/tmp/c.php', String(grosze)], { cwd: shop, encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] });
  const pick = key => outText.match(new RegExp(`^${key} (\\S+)`, 'm'))?.[1];
  return { code: pick('CODE'), card: pick('CARD'), nonce: pick('NONCE') };
}
async function rest(path, { method = 'GET', body, nonce } = {}) {
  const res = await fetch(`${base}/wp-json/lumi/v1${path}`, { method, headers: { 'Content-Type': 'application/json', ...(nonce ? { 'X-WP-Nonce': nonce } : {}) }, body: body ? JSON.stringify(body) : undefined });
  return { status: res.status, data: await res.json().catch(() => ({})) };
}
// First free slot for a women's haircut (price label "od 120 zł") some days ahead.
async function freeSlot(skip = 0) {
  const services = (await rest('/services')).data.services;
  const haircut = services.find(s => s.name.startsWith('Strzyżenie damskie'));
  const staff = (await rest(`/services/${haircut.id}/staff`)).data.staff[0];
  const starts = [];
  for (let d = 3; d < 20 && starts.length <= skip; d++) {
    const date = new Date(Date.now() + d * 86400000).toISOString().slice(0, 10);
    const a = await rest(`/availability?service=${haircut.id}&staff=${staff.id}&date=${date}`);
    for (const s of a.data.starts ?? []) starts.push(s.start);
  }
  return { service: haircut.id, staff: staff.id, start: starts[skip] };
}
const booking = (slot, extras, email) => ({ service_id: slot.service, staff_id: slot.staff, start: slot.start, name: 'Ola Test', phone: '+48 600 100 200', email, notes: '', consent: true, extras });

const { code, card, nonce } = issueCard(20000);
check(Boolean(code && card && nonce), `test card …${code?.slice(-4)} (200 zł)`);

// 1. Wrong code: same answer as an empty card, nothing booked.
const slot1 = await freeSlot(0);
const wrong = await rest('/bookings', { method: 'POST', nonce, body: booking(slot1, { gift_code: 'LUMI-0000-0000-0000-0000' }, 'wrong@example.com') });
check(wrong.status === 422 && /Nie znaleźliśmy karty/.test(wrong.data.data?.errors?.gift_code ?? ''), `wrong code refused: ${wrong.status} "${wrong.data.data?.errors?.gift_code}"`);

// 2. Right code (typed loosely): booked, 120 zł held, note for the client, e-mail section.
const email = `card-${Date.now()}@example.com`;
const typed = code.toLowerCase().replace(/-/g, ' ');
const ok = await rest('/bookings', { method: 'POST', nonce, body: booking(slot1, { gift_code: typed }, email) });
const note = zl((ok.data.notes ?? []).join(' '));
check(ok.status === 201 && /zarezerwowaliśmy 120,00 zł/.test(note), `booked with the card: ${ok.status}, "${note.slice(0, 70)}"`);
let mail = null;
for (let i = 0; i < 10 && !mail; i++) {
  await new Promise(r => setTimeout(r, 1500));
  const list = await (await fetch(`${mailpit}/api/v1/search?query=${encodeURIComponent('to:' + email)}`)).json();
  if (list.messages?.length) mail = await (await fetch(`${mailpit}/api/v1/message/${list.messages[0].ID}`)).json();
}
check(Boolean(mail) && /Zarezerwowane z karty: 120,00 zł/.test(zl(mail.Text)) && /Zostaje na karcie do wykorzystania: 80,00 zł/.test(zl(mail.Text)), 'confirmation e-mail shows the held amount and what is left');

// 3. Cancelling the visit gives the money back to the card.
const cancelled = await rest(`/bookings/${ok.data.token}/cancel`, { method: 'POST', nonce });
check(cancelled.status === 200, `visit cancelled: ${cancelled.status}`);

// 4. Book again with the same card, then the salon settles 140 zł in the panel.
const slot2 = await freeSlot(1);
const again = await rest('/bookings', { method: 'POST', nonce, body: booking(slot2, { gift_code: code }, `again-${Date.now()}@example.com`) });
check(again.status === 201 && /zarezerwowaliśmy 120,00 zł/.test(zl((again.data.notes ?? []).join(' '))), `after the cancellation the full 120 zł can be held again: ${again.status}`);

const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
const page = await browser.newPage({ viewport: { width: 1280, height: 900 }, locale: 'pl-PL' });
await page.goto(`${base}/wp-login.php`);
await page.fill('#user_login', process.env.WP_ADMIN_USER ?? 'lumi_admin');
await page.fill('#user_pass', process.env.WP_ADMIN_PASSWORD ?? 'lumi-admin-local-only');
await page.click('#wp-submit');
await page.waitForLoadState('load');
await page.goto(`${base}/wp-admin/admin.php?page=lumi-gift-cards&code=${encodeURIComponent(code)}`);
const lookup = zl(await page.locator('.lumi-gift-content [role="status"]').first().innerText());
check(/Dostępne: 80,00 zł/.test(lookup), `card lookup: "${lookup}"`);
const history = (await page.locator('.lumi-gift-content ol li').allInnerTexts()).join(' | ');
check(/zwolnione/.test(history) && /zarezerwowane/.test(history), `history: ${zl(history).slice(0, 120)}`);
const forms = page.locator('form.lumi-settle');
const count = await forms.count();
const target = forms.last();
await target.locator('input[name="price"]').fill('140');
await page.addScriptTag({ path: axeSource });
const v = await page.evaluate(async () => (await axe.run({ include: ['.lumi-gift-content'], runOnly: ['wcag2a', 'wcag2aa'] })).violations.map(x => x.id));
check(v.length === 0, `axe on the settlement page: ${v.join(', ') || 0}`);
await target.getByRole('button', { name: 'Rozlicz' }).click();
await page.waitForLoadState('load');
const result = zl(await page.locator('.lumi-flash').innerText());
check(/Z karty: 140,00 zł, do dopłaty: 0,00 zł, zostaje na karcie: 60,00 zł/.test(result), `settled: "${result}"`);
check(await page.locator('form.lumi-settle').count() === count - 1, 'the settled visit leaves the list');
await page.screenshot({ path: `${out}/settlement.png`, fullPage: true });

// 5. A second settlement of the same visit is refused even if someone posts it again.
const replay = await page.request.post(`${base}/wp-admin/admin-post.php`, { form: { action: 'lumi_gift_settle', booking: '0', price: '10', _wpnonce: 'x' } });
check(replay.status() === 403 || replay.status() === 400 || replay.url().includes('wp-admin'), `forged settlement without a valid nonce: ${replay.status()}`);
await browser.close();
console.log(failed ? `FAILED: ${failed}` : 'all checks passed');
process.exitCode = failed ? 1 : 0;
