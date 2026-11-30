// Test dostępności: axe-core na każdym stanie aplikacji (WCAG 2.0/2.1/2.2 A i AA oraz dobre praktyki).
// Uruchom: make a11y (wymaga make up). Zapisuje docs/audit/axe/axe-<data>.json i podsumowanie w konsoli.
// Kod wyjścia 1, gdy są naruszenia o wadze serious/critical (bramka). Moderate/minor są raportowane.
import { chromium } from "playwright-core";
import AxeBuilder from "@axe-core/playwright";
import { readFileSync, mkdirSync, writeFileSync, existsSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const HERE = dirname(fileURLToPath(import.meta.url));
const PROJ = join(HERE, "..", "..");
const BASE = process.env.BASE || "http://localhost:8080";
const MAIL = process.env.MAIL || "http://localhost:8025";
const CHROME = process.env.CHROME_PATH || "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome";
const TAGS = ["wcag2a", "wcag2aa", "wcag21a", "wcag21aa", "wcag22aa", "best-practice"];

function env(name) {
  if (process.env[name]) return process.env[name];
  const file = join(PROJ, ".env.example");
  if (existsSync(file)) { const m = readFileSync(file, "utf8").match(new RegExp(`^${name}=(.*)$`, "m")); if (m) return m[1].trim(); }
  return "";
}
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const DEVICES = {
  desktop: { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1, isMobile: false, hasTouch: false },
  mobile: { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true },
};
const results = [];

async function check(page, device, name, scope, { frames = true } = {}) {
  await wait(500);
  let b = new AxeBuilder({ page }).withTags(TAGS);
  if (scope) b = b.include(scope);
  if (!frames) b = b.setLegacyMode(true); // a sandboxed frame without scripts would never answer axe
  const r = await b.analyze();
  const violations = r.violations.map((v) => ({
    id: v.id, impact: v.impact, help: v.help, helpUrl: v.helpUrl, tags: v.tags.filter((t) => t.startsWith("wcag") || t === "best-practice"),
    nodes: v.nodes.length,
    examples: v.nodes.slice(0, 3).map((n) => ({ target: n.target.join(" "), html: n.html.slice(0, 160), why: (n.any[0] || n.all[0] || n.none[0] || {}).message })),
  }));
  results.push({ device, state: name, passes: r.passes.length, incomplete: r.incomplete.map((i) => i.id), violations });
  const bad = violations.reduce((s, v) => s + v.nodes, 0);
  console.log(`  ${bad ? "✗" : "✓"} ${device}/${name}: ${violations.length} naruszeń (${bad} elementów), do ręcznej oceny: ${r.incomplete.length}`);
  for (const v of violations) console.log(`      [${v.impact}] ${v.id}: ${v.help} (${v.nodes})`);
}

async function ready(page) { await page.waitForSelector(".lumi-booking.is-ready", { timeout: 15000 }); }
async function reachStep4(page, slot) {
  await page.goto(`${BASE}/rezerwacja/`); await ready(page);
  await page.locator("label.lumi-row", { hasText: "Strzyżenie damskie" }).first().click();
  await page.locator("label.lumi-row--person", { hasText: "Jakub" }).click();
  await page.waitForSelector(".lumi-day");
  await page.getByRole("button", { name: /Następny tydzień/ }).click(); await wait(1200); await page.getByRole("button", { name: /Następny tydzień/ }).click(); await wait(1200);
  const day = page.locator(".lumi-day:not([disabled])", { hasText: /19 wolnych/ }).first();
  await ((await day.count()) ? day : page.locator(".lumi-day:not([disabled])").first()).click();
  await page.waitForSelector(".lumi-slot");
  await page.locator(".lumi-slot", { hasText: new RegExp(`^${slot}$`) }).first().click();
  await page.locator(".lumi-bar .lumi-btn").click(); await page.waitForSelector(".lumi-form", { state: "visible" });
}
async function fill(page, who) {
  await page.fill('.lumi-form [name="name"]', who.name); await page.fill('.lumi-form [name="phone"]', who.phone);
  await page.fill('.lumi-form [name="email"]', who.email); await page.check('.lumi-form [name="consent"]');
}
async function mailToken(email) {
  for (let i = 0; i < 20; i++) {
    const r = await (await fetch(`${MAIL}/api/v1/search?query=${encodeURIComponent("to:" + email)}`)).json();
    if (r.messages?.[0]) { const full = await (await fetch(`${MAIL}/api/v1/message/${r.messages[0].ID}`)).json(); const m = (full.Text || "").match(/token=([0-9a-f]{32})/); if (m) return m[1]; }
    await wait(500);
  }
  throw new Error("brak maila dla " + email);
}

async function client(browser, device) {
  const slot = device === "desktop" ? "11:30" : "15:00";
  const who = { name: "Test Dostępności", phone: "+48 600 100 300", email: `gallery-a11y-${device}@example.com` };
  const ctx = await browser.newContext({ ...DEVICES[device], locale: "pl-PL", timezoneId: "Europe/Warsaw" });
  const page = await ctx.newPage();
  console.log(`\n[${device}] klient`);
  await page.goto(`${BASE}/`); await page.waitForLoadState("networkidle");
  await check(page, device, "01 strona główna");
  for (const [url, name] of [["porady/", "01b porady (lista)"], ["porady/balayage-pierwsze-dwa-tygodnie/", "01c artykuł"], ["polityka-prywatnosci/", "01d polityka prywatności"]]) {
    await page.goto(`${BASE}/${url}`); await page.waitForLoadState("networkidle"); await check(page, device, name);
  }
  await page.goto(`${BASE}/rezerwacja/`); await ready(page);
  await check(page, device, "02 rezerwacja krok 1 (usługa)");
  await page.locator("label.lumi-row", { hasText: "Strzyżenie damskie" }).first().click(); await page.waitForSelector("label.lumi-row--person");
  await check(page, device, "03 rezerwacja krok 2 (osoba)");
  await page.locator("label.lumi-row--person", { hasText: "Jakub" }).click(); await page.waitForSelector(".lumi-day"); await wait(800);
  await page.getByRole("button", { name: /Następny tydzień/ }).click(); await wait(1200); await page.getByRole("button", { name: /Następny tydzień/ }).click(); await wait(1200);
  const day = page.locator(".lumi-day:not([disabled])", { hasText: /19 wolnych/ }).first();
  await ((await day.count()) ? day : page.locator(".lumi-day:not([disabled])").first()).click(); await page.waitForSelector(".lumi-slot");
  await check(page, device, "04 rezerwacja krok 3 (termin)");
  await page.locator(".lumi-slot", { hasText: new RegExp(`^${slot}$`) }).first().click();
  await check(page, device, "05 krok 3 z wybranym terminem i paskiem");
  await page.locator(".lumi-bar .lumi-btn").click(); await page.waitForSelector(".lumi-form", { state: "visible" });
  await check(page, device, "06 rezerwacja krok 4 (dane)");
  await page.locator('.lumi-form button[type="submit"]').click(); await wait(400);
  await check(page, device, "07 krok 4 z błędami walidacji");
  const page2 = await ctx.newPage(); await reachStep4(page2, slot); await fill(page2, { name: "Inna Osoba", phone: "+48 600 100 301", email: `gallery-a11y-kolizja-${device}@example.com` });
  await fill(page, who);
  await page.locator('.lumi-form button[type="submit"]').click(); await page.waitForSelector('[data-lumi-step="5"]:not([hidden])');
  await check(page, device, "08 rezerwacja krok 5 (potwierdzenie)");
  await page.locator(".lumi-cal summary").click();
  await check(page, device, "08b lista kalendarzy");
  await page.getByRole("button", { name: "Zobacz wiadomości" }).click(); await page.frameLocator(".lumi-mails iframe").locator("h1").waitFor();
  await check(page, device, "08c podgląd wiadomości", ".lumi-mails", { frames: false });
  const mailPage = await ctx.newPage();
  for (const i of [0, 1, 2]) {
    await page.locator(".lumi-mails__tabs button").nth(i).click(); await wait(300);
    await mailPage.setContent(await page.locator(".lumi-mails iframe").getAttribute("srcdoc"));
    await check(mailPage, device, `08d treść wiadomości ${i + 1}`);
  }
  await mailPage.close();
  await page.keyboard.press("Escape");
  await page2.locator('.lumi-form button[type="submit"]').click(); await page2.waitForSelector(".lumi-note--alert:not([hidden])", { timeout: 10000 });
  await check(page2, device, "09 komunikat o zajętym terminie"); await page2.close();
  const token = await mailToken(who.email);
  await page.goto(`${BASE}/odwolanie/?token=${token}`); await page.waitForSelector(".lumi-cancel .lumi-btn");
  await check(page, device, "10 odwołanie (szczegóły)");
  await page.locator(".lumi-cancel .lumi-btn:not(.lumi-btn--ghost)").first().click(); await page.waitForSelector("text=Wizyta odwołana");
  await check(page, device, "11 odwołanie (wizyta odwołana)");
  await ctx.close();
}

async function admin(browser, device) {
  const ctx = await browser.newContext({ ...DEVICES[device], locale: "pl-PL", timezoneId: "Europe/Warsaw" });
  const page = await ctx.newPage();
  console.log(`\n[${device}] administrator (panel Vue; sprawdzany jest obszar panelu, nie rdzeń WordPressa)`);
  await page.goto(`${BASE}/wp-login.php`); await page.fill("#user_login", env("WP_ADMIN_USER") || "lumi_admin"); await page.fill("#user_pass", env("WP_ADMIN_PASSWORD"));
  await Promise.all([page.waitForURL(/wp-admin/), page.click("#wp-submit")]);
  await page.goto(`${BASE}/wp-admin/admin.php?page=lumi-panel`); await page.waitForSelector(".lp-list, .lp-sub"); await wait(600);
  // The salon is closed on Sundays: step back to Saturday, so the panel has visits to show.
  if (!(await page.locator(".lp-item").count())) { await page.getByRole("button", { name: /^Wstecz/ }).click(); await page.waitForSelector(".lp-item"); await wait(400); }
  await check(page, device, "20 panel: dziś", "#lumi-panel");
  await page.locator(".lp-item .lp-btn", { hasText: "Szczegóły" }).first().click(); await page.waitForSelector(".lp-dialog[open]");
  await check(page, device, "20b panel: okno szczegółów", "#lumi-panel");
  await page.keyboard.press("Escape");
  await page.locator(".lp-item .lp-btn", { hasText: "Odwołaj" }).first().click();
  await check(page, device, "21 panel: potwierdzenie odwołania", "#lumi-panel");
  await page.getByRole("button", { name: "Tak, odwołaj" }).click(); await page.waitForSelector(".lp-notice");
  await check(page, device, "22 panel: wizyta odwołana (komunikat)", "#lumi-panel");
  await page.getByRole("button", { name: "Wg osób" }).click(); await page.waitForSelector(".lp-tl-item");
  await check(page, device, "23 panel: dzień wg osób", "#lumi-panel");
  await page.getByRole("button", { name: "Tydzień", exact: true }).click(); await page.waitForSelector(".lp-table");
  await check(page, device, "24 panel: tydzień", "#lumi-panel");
  if (device === "desktop") {
    await page.goto(`${BASE}/wp-admin/edit.php?post_type=lumi_service`); await page.locator("#the-list .row-title").first().click(); await page.waitForSelector(".postbox", { state: "visible" });
    await check(page, device, "25 edycja usługi (pola wtyczki)", ".postbox");
  }
  await ctx.close();
}

const only = process.argv[2];
const browser = await chromium.launch({ executablePath: CHROME, headless: true });
try { for (const d of ["desktop", "mobile"]) { if (only && only !== d) continue; await client(browser, d); await admin(browser, d); } } finally { await browser.close(); }

const date = new Date().toISOString().slice(0, 10);
mkdirSync(join(PROJ, "docs", "audit", "axe"), { recursive: true });
writeFileSync(join(PROJ, "docs", "audit", "axe", `axe-${date}.json`), JSON.stringify({ date, tags: TAGS, results }, null, 2));
const all = results.flatMap((r) => r.violations);
const gate = all.filter((v) => v.impact === "serious" || v.impact === "critical");
console.log(`\nStanów: ${results.length}, naruszeń: ${all.length} (serious/critical: ${gate.length}). Raport: docs/audit/axe/axe-${date}.json`);
process.exit(gate.length ? 1 : 0);
