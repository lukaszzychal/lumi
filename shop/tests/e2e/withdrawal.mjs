// Online withdrawal (ADR 0006): step 1 answers the same for right and wrong data, the link arrives only at the order's
// e-mail, step 2 shows what was really paid (set discount shared), the confirmation is stored once and e-mailed,
// and a forged or moved link is refused. Usage: node withdrawal.mjs <orderId> <email> [baseUrl] [outDir]
import { chromium } from 'playwright-core';
import { createRequire } from 'node:module';
import { mkdirSync } from 'node:fs';

const require = createRequire(import.meta.url);
const axeSource = require.resolve('axe-core/axe.min.js');
const [orderId, email] = [process.argv[2], process.argv[3]];
const base = process.argv[4] ?? 'http://localhost:8081';
const out = process.argv[5] ?? 'shots';
const mailpit = process.env.MAILPIT ?? 'http://localhost:8026';
if (!orderId || !email) throw new Error('Usage: node withdrawal.mjs <orderId> <email>');
mkdirSync(out, { recursive: true });
let failed = 0;
const check = (ok, msg) => { console.log(`${ok ? 'ok  ' : 'FAIL'} ${msg}`); if (!ok) failed++; };
const flat = s => s.replace(/\s+/g, ' ').replace(/ /g, ' ').trim();
const mails = async (subject) => {
  const list = await (await fetch(`${mailpit}/api/v1/search?query=${encodeURIComponent(`to:${email} subject:"${subject}"`)}`)).json();
  return list.messages ?? [];
};
const axe = async (page, label) => {
  await page.addScriptTag({ path: axeSource });
  const v = await page.evaluate(async () => (await axe.run({ runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'] })).violations.map(x => x.id));
  check(v.length === 0, `axe, ${label}: ${v.join(', ') || 0}`);
};

const browser = await chromium.launch({ channel: 'chrome', args: process.env.RESOLVE ? [`--host-resolver-rules=MAP ${process.env.RESOLVE}`] : [] });
const page = await browser.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, locale: 'pl-PL' });
const errors = [];
page.on('pageerror', e => errors.push(e.message));

// Footer link: the withdrawal must be easy to find from any page.
await page.goto(`${base}/sklep/`);
check(await page.locator('footer').getByRole('link', { name: 'Odstąp od umowy' }).count() === 1, 'footer links to the withdrawal');

const request = async (number, mail) => {
  await page.goto(`${base}/odstapienie/`);
  await page.getByLabel('Numer zamówienia').fill(String(number));
  await page.getByLabel('E-mail podany przy zamówieniu').fill(mail);
  await page.getByRole('button', { name: 'Wyślij link' }).click();
  await page.waitForLoadState('load');
  return {
    status: flat(await page.locator('.lumi-withdraw-status').first().innerText()),
    preview: await page.locator('.lumi-demo-mail a[href*="odstapienie"]').count(),
  };
};
await page.goto(`${base}/odstapienie/`);
await axe(page, 'step 1');
await page.screenshot({ path: `${out}/withdraw-1.png`, fullPage: true });
const before = (await mails('Odstąpienie od umowy: zamówienie')).length;
const wrong = await request(orderId, 'ktos-inny@example.com');
const right = await request(orderId, email.toUpperCase());
check(wrong.status === right.status && /Jeśli numer zamówienia i adres e-mail się zgadzają/.test(right.status), 'step 1 answers the same for wrong and right data');
// Demo only (lumi_mail_preview): the visitor cannot open the test mailbox, so the link is shown for matching data.
check(wrong.preview === 0 && right.preview === 1, `demo mail preview only for matching data (wrong ${wrong.preview}, right ${right.preview})`);
await axe(page, 'step 1 with the demo mail preview');
await page.waitForTimeout(1500);
const sent = await mails('Odstąpienie od umowy: zamówienie');
check(sent.length === before + 1, `exactly one link e-mail, to the order's address (${sent.length - before})`);
const message = await (await fetch(`${mailpit}/api/v1/message/${sent[0].ID}`)).json();
const link = (message.HTML.match(/href="([^"]*odstapienie[^"]*)"/) ?? [])[1]?.replace(/&amp;/g, '&');
check(Boolean(link), 'the e-mail holds the step 2 link');

// A moved or forged link is refused.
const forged = new URL(link);
forged.searchParams.set('do', String(Number(forged.searchParams.get('do')) + 86400));
await page.goto(forged.toString());
check(/nieważny albo wygasł/.test(await page.locator('.lumi-withdraw-main').innerText()), 'a link with a longer validity typed in is refused');

await page.goto(link);
const step2 = flat(await page.locator('.lumi-withdraw-main').innerText());
check(/Krok 2 z 2/.test(step2) && step2.includes(String(orderId)), 'step 2 opens from the e-mail link');
check(/olejek.*53,10 zł/i.test(step2), `the oil shows what was really paid after the set discount (59 → 53,10 zł): "${(step2.match(/[^,]*olejek[^,]*, [\d,]+ zł/i) ?? [''])[0]}"`);
check(/do \d{1,2}\.\d{2}\.\d{4} \(15 dni\)/.test(step2), `deadline shown with days left: "${(step2.match(/Termin[^)]*\)/) ?? [''])[0]}"`);
await axe(page, 'step 2');
await page.getByRole('button', { name: 'Potwierdzam odstąpienie' }).click();
await page.waitForLoadState('load');
check(/Zaznacz, co zwracasz/.test(await page.locator('.lumi-withdraw-main').innerText()), 'confirming nothing asks to choose');
await page.getByRole('checkbox', { name: /olejek/i }).check();
await page.screenshot({ path: `${out}/withdraw-2.png`, fullPage: true });
await page.getByRole('button', { name: 'Potwierdzam odstąpienie' }).click();
await page.waitForLoadState('load');
const done = flat(await page.locator('.lumi-withdraw-main').innerText());
check(/przyjęte \d{1,2}\.\d{2}\.\d{4}, \d{2}:\d{2}/.test(done) && /Do zwrotu: 53,10 zł/.test(done), `confirmation with date, time and amount: "${done.slice(0, 120)}"`);
await page.screenshot({ path: `${out}/withdraw-3.png`, fullPage: true });
await page.waitForTimeout(1500);
const proof = await mails('Potwierdzenie odstąpienia od umowy');
check(proof.length >= 1, 'the proof is e-mailed to the customer');

// Reopening the link (or a second confirm) shows the stored withdrawal instead of a new one.
await page.goto(link);
check(/przyjęte/.test(await page.locator('.lumi-withdraw-main').innerText()), 'the link now shows the stored withdrawal');

check(errors.length === 0, errors.length ? 'JS errors: ' + errors.join(' | ') : 'no JS errors');
await browser.close();
console.log(failed ? `FAILED: ${failed}` : 'all checks passed');
process.exitCode = failed ? 1 : 0;
