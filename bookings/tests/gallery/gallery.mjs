// Galeria zrzutów: przechodzi scenariusze klienta i administratora na lokalnym środowisku (make up) i zapisuje PNG
// samej strony (bez paska adresu) do docs/gallery/{desktop,mobile}. Uruchom: make gallery
import { chromium } from "playwright-core";
import { readFileSync, mkdirSync, writeFileSync, existsSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const HERE = dirname(fileURLToPath(import.meta.url));
const PROJ = join(HERE, "..", "..");
const BASE = "http://localhost:8080";
const MAIL = "http://localhost:8025";
const CHROME = process.env.CHROME_PATH || "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome";

// Dane logowania do LOKALNEGO panelu (wartości testowe z .env.example, nigdzie nie wypisywane).
function env(name) {
  if (process.env[name]) return process.env[name];
  const file = join(PROJ, ".env.example");
  if (existsSync(file)) {
    const m = readFileSync(file, "utf8").match(new RegExp(`^${name}=(.*)$`, "m"));
    if (m) return m[1].trim();
  }
  return "";
}
const ADMIN_USER = env("WP_ADMIN_USER") || "lumi_admin";
const ADMIN_PASS = env("WP_ADMIN_PASSWORD");

const manifest = [];
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

async function shot(page, device, file, title, scenario, opts = {}) {
  const dir = join(PROJ, "docs", "gallery", device);
  mkdirSync(dir, { recursive: true });
  await wait(450); // koniec animacji
  // Desktop: kadr od góry strony (bez uciętego nagłówka po przewinięciu do kroku), chyba że ma być widoczny komunikat.
  if (device === "desktop" && !opts.keepScroll && !opts.full) await page.evaluate(() => window.scrollTo(0, 0));
  await page.screenshot({ path: join(dir, `${file}.png`), fullPage: opts.full ?? false, clip: opts.clip });
  manifest.push({ device, file: `${device}/${file}.png`, title, scenario });
  console.log(`  ${device}/${file}.png  ${title}`);
}

const DEVICES = {
  desktop: { viewport: { width: 1440, height: 1100 }, deviceScaleFactor: 1.5, isMobile: false, hasTouch: false },
  mobile: { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true },
};

async function newCtx(browser, device) {
  return browser.newContext({ ...DEVICES[device], locale: "pl-PL", timezoneId: "Europe/Warsaw", reducedMotion: "reduce" });
}

async function ready(page) {
  await page.waitForSelector(".lumi-booking.is-ready", { timeout: 15000 });
}

/** Dochodzi do kroku 4 (dane) z wybranym dniem następnego tygodnia i godziną. */
async function reachStep4(page, slotText) {
  await page.goto(`${BASE}/rezerwacja/`);
  await ready(page);
  await page.locator("label.lumi-row", { hasText: "Strzyżenie damskie" }).first().click();
  await page.locator("label.lumi-row--person", { hasText: "Jakub" }).click();
  await page.waitForSelector(".lumi-day");
  await page.getByRole("button", { name: /Następny tydzień/ }).click(); await wait(1200); await page.getByRole("button", { name: /Następny tydzień/ }).click();
  await wait(1200);
  await page.locator(".lumi-day:not([disabled])").first().click();
  await page.waitForSelector(".lumi-slot");
  await page.locator(".lumi-slot", { hasText: new RegExp(`^${slotText}$`) }).first().click();
  await page.locator(".lumi-bar .lumi-btn").click();
  await page.waitForSelector(".lumi-form", { state: "visible" });
}

async function fillForm(page, who) {
  await page.fill('.lumi-form [name="name"]', who.name);
  await page.fill('.lumi-form [name="phone"]', who.phone);
  await page.fill('.lumi-form [name="email"]', who.email);
  await page.check('.lumi-form [name="consent"]');
}

async function mailTokenFor(email) {
  for (let i = 0; i < 20; i++) {
    const r = await (await fetch(`${MAIL}/api/v1/search?query=${encodeURIComponent("to:" + email)}`)).json();
    const msg = r.messages?.[0];
    if (msg) {
      const full = await (await fetch(`${MAIL}/api/v1/message/${msg.ID}`)).json();
      const m = (full.Text || "").match(/token=([0-9a-f]{32})/);
      if (m) return { id: msg.ID, token: m[1] };
    }
    await wait(500);
  }
  throw new Error("brak maila dla " + email);
}

/** Czeka na ekran edycji wpisu (klasyczny albo blokowy) i zamyka okno powitalne edytora blokowego. */
async function editorReady(page) {
  await page.waitForSelector(".postbox, .editor-visual-editor, .edit-post-layout", { state: "visible", timeout: 30000 });
  await wait(1500);
  for (const sel of ['button[aria-label="Zamknij"]', 'button[aria-label="Close"]', ".components-modal__header button"]) {
    const btn = page.locator(sel).first();
    if (await btn.isVisible().catch(() => false)) { await btn.click().catch(() => {}); await wait(400); }
  }
}

/** Mail w Mailpit: ukrywa listę innych wiadomości (desktop: przez przycięcie kadru) i skraca adres lokalny w linku do „https://…/odwolanie/?token=…”. */
async function maskMail(page, device) {
  await page.evaluate(() => {
    const w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    for (let n = w.nextNode(); n; n = w.nextNode()) {
      n.nodeValue = n.nodeValue.replace(/http:\/\/localhost:8080\/odwolanie\/\?token=[0-9a-f]+/g, "https://…/odwolanie/?token=…");
    }
  });
}

async function clientScenario(browser, device) {
  const who = device === "desktop"
    ? { name: "Anna Kowalska", phone: "+48 600 100 200", email: "gallery-desktop@example.com", slot: "10:30" }
    : { name: "Marta Zielińska", phone: "+48 600 100 201", email: "gallery-mobile@example.com", slot: "14:00" };
  const ctx = await newCtx(browser, device);
  const page = await ctx.newPage();
  console.log(`\n[${device}] klient`);

  // 1. Strona główna i cennik
  await page.goto(`${BASE}/`);
  await page.waitForLoadState("networkidle");
  await shot(page, device, "01-strona-glowna", "Strona główna Studio Lumi", "Klient: pierwsze wrażenie");
  await shot(page, device, "02-strona-glowna-cennik", "Cała strona z cennikiem", "Klient: cennik", { full: true });

  // 2. Rezerwacja krok po kroku
  await page.goto(`${BASE}/rezerwacja/`);
  await ready(page);
  await shot(page, device, "03-rezerwacja-krok1-usluga", "Krok 1: wybór usługi", "Klient: rezerwacja");
  await page.locator("label.lumi-row", { hasText: "Strzyżenie damskie" }).first().click();
  await page.waitForSelector("label.lumi-row--person");
  await shot(page, device, "04-rezerwacja-krok2-osoba", "Krok 2: wybór osoby", "Klient: rezerwacja");
  await page.locator("label.lumi-row--person", { hasText: "Jakub" }).click();
  await page.waitForSelector(".lumi-day");
  await wait(800);
  // Pełny dzień następnego tygodnia (bieżący tydzień bywa prawie minięty i ma 1-2 wolne godziny).
  await page.getByRole("button", { name: /Następny tydzień/ }).click(); await wait(1200); await page.getByRole("button", { name: /Następny tydzień/ }).click();
  await wait(1200);
  const fullDay = page.locator(".lumi-day:not([disabled])", { hasText: /19 wolnych/ }).first();
  await ((await fullDay.count()) ? fullDay : page.locator(".lumi-day:not([disabled])").first()).click();
  await page.waitForSelector(".lumi-slot");
  await shot(page, device, "05-rezerwacja-krok3-termin", "Krok 3: dzień i godzina (łuk światła)", "Klient: rezerwacja");
  await page.locator(".lumi-slot", { hasText: new RegExp(`^${who.slot}$`) }).first().click();
  await shot(page, device, "06-rezerwacja-krok3-wybrany-termin", "Wybrany termin i pasek „Dalej”", "Klient: rezerwacja");
  await page.locator(".lumi-bar .lumi-btn").click();
  await page.waitForSelector(".lumi-form");
  await shot(page, device, "07-rezerwacja-krok4-dane", "Krok 4: dane klientki", "Klient: rezerwacja");
  await page.locator('.lumi-form button[type="submit"]').click();
  await wait(400);
  await shot(page, device, "08-rezerwacja-krok4-walidacja", "Walidacja formularza z czytelnymi komunikatami", "Klient: błędy formularza");

  // 3. Kolizja: druga osoba zajmuje ten sam termin w trakcie wypełniania
  const page2 = await ctx.newPage();
  await reachStep4(page2, who.slot);
  await fillForm(page2, { name: "Piotr Nowak", phone: "+48 600 100 299", email: "gallery-kolizja@example.com" });
  await fillForm(page, who);
  await shot(page, device, "09-rezerwacja-krok4-wypelnione", "Wypełniony formularz ze zgodą", "Klient: rezerwacja");
  await page.locator('.lumi-form button[type="submit"]').click();
  await page.waitForSelector('[data-lumi-step="5"]:not([hidden])');
  await shot(page, device, "10-rezerwacja-krok5-potwierdzenie", "Potwierdzenie rezerwacji", "Klient: rezerwacja");
  await page2.locator('.lumi-form button[type="submit"]').click();
  await page2.waitForSelector(".lumi-note--alert:not([hidden])", { timeout: 10000 });
  await shot(page2, device, "11-kolizja-termin-zajety", "Termin zajęty przez kogoś innego: komunikat zamiast podwójnej rezerwacji", "Klient: kolizja terminów", { keepScroll: true });
  await page2.close();

  await page.getByRole("button", { name: "Zobacz wiadomości" }).click();
  await page.frameLocator(".lumi-mails iframe").locator("h1").waitFor();
  await shot(page, device, "10b-podglad-wiadomosci", "Podgląd wiadomości do klientki", "Klient: wiadomości", { keepScroll: true });
  await page.keyboard.press("Escape");

  // 4. Mail z potwierdzeniem i odwołanie
  const { id, token } = await mailTokenFor(who.email);
  const mailPage = await ctx.newPage();
  await mailPage.goto(`${MAIL}/view/${id}`);
  await mailPage.waitForLoadState("networkidle");
  await maskMail(mailPage, device);
  await shot(mailPage, device, "12-mail-potwierdzenie", "Mail z potwierdzeniem i linkiem do odwołania", "Klient: mail", { clip: device === "desktop" ? { x: 346, y: 56, width: 1094, height: 470 } : { x: 0, y: 0, width: 390, height: 640 } });
  await mailPage.close();
  await page.goto(`${BASE}/odwolanie/?token=${token}`);
  await page.waitForSelector(".lumi-cancel .lumi-btn");
  await shot(page, device, "13-odwolanie-szczegoly", "Odwołanie wizyty: szczegóły z linku", "Klient: odwołanie");
  await page.locator(".lumi-cancel .lumi-btn:not(.lumi-btn--ghost)").first().click();
  await page.waitForSelector("text=Wizyta odwołana");
  await shot(page, device, "14-odwolanie-gotowe", "Wizyta odwołana, termin znów wolny", "Klient: odwołanie");
  await ctx.close();
}

async function adminScenario(browser, device) {
  const ctx = await newCtx(browser, device);
  const page = await ctx.newPage();
  console.log(`\n[${device}] administrator`);
  await page.goto(`${BASE}/wp-login.php`);
  await page.fill("#user_login", ADMIN_USER);
  await page.fill("#user_pass", ADMIN_PASS);
  await Promise.all([page.waitForURL(/wp-admin/), page.click("#wp-submit")]);

  await page.goto(`${BASE}/wp-admin/admin.php?page=lumi-panel`);
  await page.waitForSelector(".lp-list, .lp-sub");
  await wait(600);
  // The salon is closed on Sundays: step back to Saturday, so the panel has visits to show.
  if (!(await page.locator(".lp-item").count())) { await page.getByRole("button", { name: /^Wstecz/ }).click(); await page.waitForSelector(".lp-item"); await wait(400); }
  await shot(page, device, "20-panel-dzis", "Panel: wizyty na dziś", "Administrator: panel wizyt");
  await page.getByRole("button", { name: "Wg osób" }).click();
  await page.waitForSelector(".lp-tl-item");
  await shot(page, device, "21-panel-dzien-wg-osob", "Panel: dzień wg osób", "Administrator: panel wizyt");
  await page.getByRole("button", { name: "Tydzień", exact: true }).click();
  await page.waitForSelector(".lp-table");
  await shot(page, device, "22-panel-tydzien", "Panel: tydzień z obłożeniem", "Administrator: panel wizyt");
  await page.getByRole("button", { name: "Dziś", exact: true }).first().click();
  await page.waitForSelector(".lp-list");
  await page.locator(".lp-item .lp-btn", { hasText: "Odwołaj" }).first().click();
  await shot(page, device, "23-panel-odwolanie-potwierdzenie", "Panel: potwierdzenie odwołania wizyty", "Administrator: odwołanie z panelu");
  await page.getByRole("button", { name: "Tak, odwołaj" }).click();
  await page.waitForSelector(".lp-notice");
  await shot(page, device, "24-panel-wizyta-odwolana", "Panel: wizyta odwołana, klientka dostaje wiadomość", "Administrator: odwołanie z panelu");

  if (device === "desktop") {
    // Edycja cennika i zespołu (właścicielka sama zarządza ofertą)
    await page.goto(`${BASE}/wp-admin/edit.php?post_type=lumi_service`);
    await page.waitForSelector("#the-list");
    await shot(page, device, "26-admin-uslugi", "Administrator: lista usług salonu", "Administrator: cennik");
    await page.locator("#the-list .row-title").first().click();
    await editorReady(page);
    await shot(page, device, "27-admin-usluga-edycja", "Administrator: edycja usługi (czas, przerwa, cena)", "Administrator: cennik");
    await page.goto(`${BASE}/wp-admin/edit.php?post_type=lumi_staff`);
    await page.waitForSelector("#the-list");
    await shot(page, device, "28-admin-zespol", "Administrator: zespół salonu", "Administrator: zespół");
    await page.locator("#the-list .row-title").first().click();
    await editorReady(page);
    await shot(page, device, "29-admin-osoba-grafik", "Administrator: grafik pracy i urlopy osoby", "Administrator: zespół");
  }
  await ctx.close();
}

const only = process.argv[2]; // np. desktop | mobile
const browser = await chromium.launch({ executablePath: CHROME, headless: true });
try {
  for (const device of ["desktop", "mobile"]) {
    if (only && only !== device) continue;
    await clientScenario(browser, device);
    await adminScenario(browser, device);
  }
} finally {
  await browser.close();
}
const mf = join(PROJ, "docs", "gallery", "manifest.json");
let prev = [];
try { prev = JSON.parse(readFileSync(mf, "utf8")); } catch {}
const merged = [...prev.filter((p) => !manifest.some((m) => m.file === p.file)), ...manifest].sort((a, b) => a.file.localeCompare(b.file));
writeFileSync(mf, JSON.stringify(merged, null, 2));
console.log(`\nGotowe: ${manifest.length} zrzutów, manifest: docs/gallery/manifest.json`);
