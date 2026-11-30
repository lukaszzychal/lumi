// Ręczna warstwa dostępności w wersji zautomatyzowanej (to, czego axe nie sprawdza):
//  1. przejście procesu rezerwacji SAMĄ klawiaturą (Tab, Spacja, Enter), kolejność i widoczność fokusu, pułapki,
//  2. zarządzanie fokusem po zmianie kroku i w panelu (odwołanie),
//  3. układ przy 320 px (reflow, WCAG 1.4.10) i przy powiększeniu 200% (szerokość 640 px na ekranie 1280 px),
//  4. odstępy tekstu (WCAG 1.4.12) i prefers-reduced-motion,
//  5. drzewo dostępności (ariaSnapshot) jako przybliżenie tego, co czyta czytnik ekranu.
// To NIE jest VoiceOver: prawdziwy czytnik ocenia człowiek (lista w docs/A11Y-TESTING.md).
// Uruchom: make a11y-manual (wymaga make up). Wynik: docs/audit/a11y-manual/.
import { chromium } from "playwright-core";
import { readFileSync, mkdirSync, writeFileSync, existsSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const HERE = dirname(fileURLToPath(import.meta.url));
const PROJ = join(HERE, "..", "..");
const BASE = process.env.BASE || "http://localhost:8080";
const MAIL = process.env.MAIL || "http://localhost:8025";
const CHROME = process.env.CHROME_PATH || "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome";
const OUT = join(PROJ, "docs", "audit", "a11y-manual");
mkdirSync(OUT, { recursive: true });
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
function env(name) {
  if (process.env[name]) return process.env[name];
  const f = join(PROJ, ".env.example");
  if (existsSync(f)) { const m = readFileSync(f, "utf8").match(new RegExp(`^${name}=(.*)$`, "m")); if (m) return m[1].trim(); }
  return "";
}
const findings = [];
const log = (ok, area, msg) => { console.log(`  ${ok ? "✓" : "✗"} ${area}: ${msg}`); if (!ok) findings.push({ area, msg }); };

/** Opis elementu z fokusem i czy ma widoczny wskaźnik fokusu (obrys/cień na elemencie lub na etykiecie/rodzicu). */
const describeFocus = () => {
  const el = document.activeElement;
  if (!el || el === document.body) return { tag: "BODY", name: "", indicator: false };
  const has = (n) => { const s = getComputedStyle(n); return (s.outlineStyle !== "none" && parseFloat(s.outlineWidth) > 0) || (s.boxShadow && s.boxShadow !== "none"); };
  const holder = el.closest("label") || el.parentElement;
  const name = (el.getAttribute("aria-label") || el.labels?.[0]?.innerText || el.innerText || el.value || el.name || "").trim().replace(/\s+/g, " ").slice(0, 40);
  return { tag: el.tagName, type: el.type || "", name, indicator: has(el) || (holder && has(holder)) || (el.type === "radio" && holder && getComputedStyle(holder).borderColor !== getComputedStyle(document.body).borderColor) };
};

async function tabUntil(page, selector, trail, max = 70) {
  for (let i = 0; i < max; i++) {
    await page.keyboard.press("Tab");
    const info = await page.evaluate(describeFocus);
    trail.push(info);
    const hit = await page.evaluate((s) => document.activeElement?.matches(s), selector);
    if (hit) return true;
  }
  return false;
}

async function keyboardFlow(browser) {
  console.log("\n[1] Proces rezerwacji tylko klawiaturą");
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 }, locale: "pl-PL", timezoneId: "Europe/Warsaw" });
  const page = await ctx.newPage();
  const trail = [];
  await page.goto(`${BASE}/rezerwacja/`); await page.waitForSelector(".lumi-booking.is-ready");
  // Pominięcie nawigacji: pierwszy Tab powinien trafić w link „Przejdź do treści” (skip link).
  await page.keyboard.press("Tab");
  const first = await page.evaluate(describeFocus);
  log(/tre|content|main/i.test(first.name), "skip link", `pierwszy Tab: „${first.name}”`);
  await page.keyboard.press("Shift+Tab");

  let ok = await tabUntil(page, 'input[name="lumi-service"]', trail);
  log(ok, "krok 1", "da się dojść do listy usług klawiszem Tab");
  await page.keyboard.press("Space"); await wait(1200);
  const step2 = await page.evaluate(() => document.querySelector(".lumi-stepname")?.textContent);
  log(/Krok 2/.test(step2 || ""), "krok 1→2", `Spacja wybiera usługę i przechodzi dalej („${step2}”)`);
  const f2 = await page.evaluate(() => document.activeElement?.closest("[data-lumi-step]")?.getAttribute("data-lumi-step") + ":" + document.activeElement?.tagName);
  log(/^2:H2$/.test(f2), "fokus po kroku 1→2", `fokus na nagłówku nowego kroku (jest: ${f2})`);

  ok = await tabUntil(page, 'input[name="lumi-staff"]', trail);
  log(ok, "krok 2", "da się dojść do listy osób");
  await page.keyboard.press("Space"); await wait(2500);
  const f3 = await page.evaluate(() => document.activeElement?.closest("[data-lumi-step]")?.getAttribute("data-lumi-step") + ":" + document.activeElement?.tagName);
  log(/^3:H2$/.test(f3), "fokus po kroku 2→3", `fokus na nagłówku kroku 3 (jest: ${f3})`);

  await page.keyboard.press("Tab"); // pierwszy element po nagłówku: poprzedni tydzień (lub dalej)
  ok = await tabUntil(page, ".lumi-day:not([disabled])", trail);
  log(ok, "krok 3", "da się dojść do przycisku dnia");
  await page.keyboard.press("Enter"); await wait(600);
  ok = await tabUntil(page, ".lumi-slot", trail, 15);
  log(ok, "krok 3", "po wyborze dnia Tab dochodzi do godzin");
  await page.keyboard.press("Enter"); await wait(300);
  const sel = await page.evaluate(() => document.activeElement?.getAttribute("aria-pressed"));
  log(sel === "true", "krok 3", `wybrana godzina oznaczona aria-pressed (jest: ${sel})`);
  ok = await tabUntil(page, ".lumi-bar .lumi-btn", trail, 40);
  log(ok, "krok 3", "przycisk „Dalej” dostępny z klawiatury");
  await page.keyboard.press("Enter"); await wait(900);

  ok = await tabUntil(page, '.lumi-form [name="name"]', trail, 10);
  log(ok, "krok 4", "dojście do pola imienia");
  await page.keyboard.type("Test Klawiatury");
  await page.keyboard.press("Tab"); await page.keyboard.type("+48 600 100 400");
  await page.keyboard.press("Tab"); await page.keyboard.type("gallery-a11y-klawiatura@example.com");
  ok = await tabUntil(page, '.lumi-form [name="consent"]', trail, 10);
  await page.keyboard.press("Space");
  ok = await tabUntil(page, '.lumi-form button[type="submit"]', trail, 10);
  await page.keyboard.press("Enter"); await wait(2500);
  const done = await page.evaluate(() => !document.querySelector('[data-lumi-step="5"]')?.hidden);
  log(done, "krok 4→5", "formularz wysłany Enterem, widać potwierdzenie");
  const f5 = await page.evaluate(() => document.activeElement?.closest("[data-lumi-step]")?.getAttribute("data-lumi-step") + ":" + document.activeElement?.tagName);
  log(/^5:H2$/.test(f5), "fokus po wysłaniu", `fokus na nagłówku potwierdzenia (jest: ${f5})`);

  const bad = trail.filter((t) => !t.indicator && t.tag !== "BODY");
  log(bad.length === 0, "widoczność fokusu", bad.length ? `bez wskaźnika: ${[...new Set(bad.map((b) => b.tag + ":" + b.name))].slice(0, 6).join(" | ")}` : `wszystkie ${trail.length} zatrzymań fokusu mają widoczny wskaźnik`);
  writeFileSync(join(OUT, "kolejnosc-fokusu.json"), JSON.stringify(trail, null, 1));

  // Walidacja: Enter w pustym formularzu ma przenieść fokus na pierwsze błędne pole
  await page.goto(`${BASE}/rezerwacja/`); await page.waitForSelector(".lumi-booking.is-ready");
  await page.locator("label.lumi-row").first().click(); await page.waitForSelector("label.lumi-row--person");
  await page.locator("label.lumi-row--person").nth(1).click(); await page.waitForSelector(".lumi-day");
  await page.getByRole("button", { name: /Następny tydzień/ }).click(); await wait(1200); await page.getByRole("button", { name: /Następny tydzień/ }).click(); await wait(1200);
  await page.locator(".lumi-day:not([disabled])").first().click(); await page.waitForSelector(".lumi-slot");
  await page.locator(".lumi-slot").nth(2).click(); await page.locator(".lumi-bar .lumi-btn").click(); await page.waitForSelector(".lumi-form", { state: "visible" });
  await wait(600); // po zakończeniu przejścia do kroku (ustawienie fokusu na nagłówku trwa ułamek sekundy)
  await page.locator('.lumi-form button[type="submit"]').focus(); await page.keyboard.press("Enter"); await wait(500);
  const errFocus = await page.evaluate(() => document.activeElement?.name);
  log(errFocus === "name", "walidacja", `po błędzie fokus trafia na pierwsze błędne pole (jest: ${errFocus})`);
  const live = await page.evaluate(() => ({ status: !!document.querySelector('[role="status"],[aria-live="polite"]'), alert: !!document.querySelector('[role="alert"]') }));
  log(live.status && live.alert, "komunikaty", "są regiony role=status i role=alert dla czytnika ekranu");
  await ctx.close();
}

async function panelFocus(browser) {
  console.log("\n[2] Panel administratora: zarządzanie fokusem");
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 }, locale: "pl-PL" });
  const page = await ctx.newPage();
  await page.goto(`${BASE}/wp-login.php`); await page.fill("#user_login", env("WP_ADMIN_USER") || "lumi_admin"); await page.fill("#user_pass", env("WP_ADMIN_PASSWORD"));
  await Promise.all([page.waitForURL(/wp-admin/), page.click("#wp-submit")]);
  await page.goto(`${BASE}/wp-admin/admin.php?page=lumi-panel`); await page.waitForSelector(".lp-list, .lp-sub"); await wait(600);
  // The salon is closed on Sundays: step back to Saturday.
  if (!(await page.locator(".lp-item").count())) await page.getByRole("button", { name: /^Wstecz/ }).click();
  await page.waitForSelector(".lp-item .lp-btn");
  const target = page.locator(".lp-item .lp-btn", { hasText: "Odwołaj" }).first();
  await target.focus(); await page.keyboard.press("Enter"); await wait(300);
  const inAsk = await page.evaluate(() => !!document.activeElement?.closest(".lp-ask"));
  log(inAsk, "panel: pytanie o odwołanie", `po Enter fokus przechodzi na pytanie potwierdzające (w .lp-ask: ${inAsk})`);
  const safe = await page.evaluate(() => document.activeElement?.textContent?.trim());
  log(safe === "Nie", "panel: bezpieczna odpowiedź", `fokus startuje na „Nie”, a nie na akcji niszczącej (jest: ${safe})`);
  await page.keyboard.press("Shift+Tab"); // „Tak, odwołaj” jest tuż przed „Nie”
  await page.keyboard.press("Enter"); await wait(2200);
  const afterTag = await page.evaluate(() => { const a = document.activeElement; return a && a !== document.body ? a.tagName + ":" + (a.className || "") : "BODY"; });
  log(/lp-notice/.test(afterTag), "panel: po odwołaniu", `fokus na komunikacie o wyniku, nie ginie po usunięciu przycisku (jest: ${afterTag})`);
  const notice = await page.evaluate(() => !!document.querySelector('.lp-notice[role="status"]'));
  log(notice, "panel: komunikat", "komunikat o odwołaniu ma role=status");
  await ctx.close();
}

async function reflow(browser) {
  console.log("\n[3] Reflow 320 px i powiększenie 200%, odstępy tekstu, ruch");
  const sizes = [{ n: "320 px", w: 320, h: 640 }, { n: "200% (640 px)", w: 640, h: 450 }];
  const pages = [["/", "strona główna"], ["/rezerwacja/", "rezerwacja krok 1"]];
  for (const s of sizes) {
    const ctx = await browser.newContext({ viewport: { width: s.w, height: s.h }, locale: "pl-PL", timezoneId: "Europe/Warsaw" });
    const page = await ctx.newPage();
    for (const [u, name] of pages) {
      await page.goto(BASE + u); await page.waitForLoadState("networkidle"); await wait(600);
      const r = await page.evaluate(() => {
        const de = document.documentElement; const off = [];
        for (const el of document.body.querySelectorAll("*")) {
          const b = el.getBoundingClientRect(); const st = getComputedStyle(el);
          if (b.width === 0 || st.visibility === "hidden" || st.position === "fixed" || st.position === "absolute") continue;
          if (b.right > de.clientWidth + 1 && b.left < de.clientWidth) off.push(el.tagName + "." + String(el.className).slice(0, 30));
        }
        return { overflow: de.scrollWidth > de.clientWidth + 1, scrollW: de.scrollWidth, cw: de.clientWidth, off: [...new Set(off)].slice(0, 5) };
      });
      log(!r.overflow && r.off.length === 0, `${s.n}: ${name}`, r.overflow ? `poziome przewijanie (${r.scrollW} > ${r.cw}); elementy: ${r.off.join(", ")}` : "bez poziomego przewijania i bez wystających elementów");
    }
    // krok 3 i 4 (najbardziej złożone ekrany)
    await page.goto(`${BASE}/rezerwacja/`); await page.waitForSelector(".lumi-booking.is-ready");
    await page.locator("label.lumi-row").first().click(); await page.waitForSelector("label.lumi-row--person");
    await page.locator("label.lumi-row--person").nth(1).click(); await page.waitForSelector(".lumi-day"); await wait(1500);
    const r3 = await page.evaluate(() => { const de = document.documentElement; return { o: de.scrollWidth > de.clientWidth + 1, w: de.scrollWidth, cw: de.clientWidth }; });
    log(!r3.o, `${s.n}: rezerwacja krok 3 (termin)`, r3.o ? `poziome przewijanie (${r3.w} > ${r3.cw})` : "bez poziomego przewijania");
    await page.screenshot({ path: join(OUT, `reflow-${s.w}-krok3.png`) });
    await ctx.close();
  }
  // odstępy tekstu WCAG 1.4.12
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, locale: "pl-PL" });
  const page = await ctx.newPage();
  await page.goto(`${BASE}/rezerwacja/`); await page.waitForSelector(".lumi-booking.is-ready");
  await page.addStyleTag({ content: "*{line-height:1.5!important;letter-spacing:.12em!important;word-spacing:.16em!important} p{margin-bottom:2em!important}" });
  await wait(500);
  const clip = await page.evaluate(() => {
    const bad = [];
    for (const el of document.body.querySelectorAll("button,a,label,h1,h2,h3,p,span,li")) {
      const st = getComputedStyle(el); if (st.overflow === "visible" || el.offsetWidth === 0 || /screen-reader|lumi-sr|skip-link/.test(String(el.className))) continue; // elementy ukryte z założenia
      if (el.scrollHeight > el.clientHeight + 2 || el.scrollWidth > el.clientWidth + 2) bad.push(el.tagName + "." + String(el.className).slice(0, 24));
    }
    return [...new Set(bad)].slice(0, 6);
  });
  log(clip.length === 0, "odstępy tekstu (1.4.12)", clip.length ? `ucięta treść: ${clip.join(", ")}` : "po zwiększeniu odstępów nic nie jest ucięte");
  await ctx.close();
  // ruch
  const rctx = await browser.newContext({ viewport: { width: 1280, height: 800 }, reducedMotion: "reduce" });
  const rp = await rctx.newPage();
  await rp.goto(`${BASE}/rezerwacja/`); await rp.waitForSelector(".lumi-booking.is-ready"); await wait(400);
  const anim = await rp.evaluate(() => {
    const out = [];
    for (const el of document.body.querySelectorAll("*")) {
      const s = getComputedStyle(el);
      const t = parseFloat(s.transitionDuration) || 0, a = parseFloat(s.animationDuration) || 0;
      if ((t > 0.011 || (a > 0.011 && s.animationName !== "none"))) out.push(el.tagName + "." + String(el.className).slice(0, 26) + " (" + (t || a) + "s)");
    }
    return [...new Set(out)].slice(0, 8);
  });
  log(anim.length === 0, "prefers-reduced-motion", anim.length ? `nadal animowane: ${anim.join(", ")}` : "przy ograniczeniu ruchu nic się nie animuje");
  await rctx.close();
}

async function ariaTree(browser) {
  console.log("\n[4] Drzewo dostępności (przybliżenie czytnika ekranu)");
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 }, locale: "pl-PL" });
  const page = await ctx.newPage();
  const states = [["strona-glowna", "/"], ["rezerwacja-krok1", "/rezerwacja/"]];
  for (const [n, u] of states) {
    await page.goto(BASE + u); await page.waitForLoadState("networkidle"); await wait(600);
    const snap = await page.locator("body").ariaSnapshot();
    writeFileSync(join(OUT, `aria-${n}.yaml`), snap);
    const heads = [...snap.matchAll(/heading "([^"]+)" \[level=(\d)\]/g)].map((m) => `h${m[2]}`);
    log(heads[0] === "h1", `drzewo: ${n}`, `pierwszy nagłówek: ${heads[0] || "brak"}; nagłówki: ${heads.join(" ")}; landmarki: ${["banner", "main", "contentinfo", "navigation"].filter((l) => snap.includes(l)).join(", ")}`);
  }
  // Jedno zatrzymanie czytnika na pozycję listy (bez powtórzeń): VoiceOver czytał usługę raz jako radio i drugi raz jako tekst w środku.
  await page.goto(`${BASE}/rezerwacja/`); await page.waitForSelector(".lumi-booking.is-ready"); await wait(500);
  const step1 = await page.locator(".lumi-booking").ariaSnapshot();
  const dup = (step1.match(/Głęboka odbudowa włosa/g) || []).length;
  log(dup === 1, "czytnik: lista usług bez powtórzeń", `nazwa usługi występuje w drzewie ${dup} raz(y) (powinien być 1)`);
  const radios = [...step1.matchAll(/radio "([^"]+)"/g)].map((m) => m[1]);
  log(radios.length > 0 && radios.every((r) => /,/.test(r) && r.length < 80), "czytnik: zwięzła nazwa usługi", `${radios.length} pozycji, np. „${radios[0] || ""}” (nazwa, cena, czas)`);
  log(!/progressbar/.test(step1), "czytnik: pasek postępu nie dubluje „Krok X z 5”", "pasek ukryty przed czytnikiem");
  const regions = (step1.match(/region "/g) || []).length;
  log(regions === 0, "czytnik: bez nazwanych regionów", `${regions} nazwanych regionów w kroku 1 (nagłówek kroku wystarcza; VoiceOver mówił „region” przy każdym wejściu)`);
  await page.locator("label.lumi-row").first().click(); await page.waitForSelector("label.lumi-row--person"); await wait(700);
  const step2 = await page.locator('[data-lumi-step="2"]').ariaSnapshot();
  const people = [...step2.matchAll(/radio "([^"]+)"/g)].map((m) => m[1]);
  log(people.length > 0 && people.every((p) => p.length < 30), "czytnik: osoby jako samo imię", `pozycje: ${people.join(" | ")}`);
  await page.locator("label.lumi-row--person").nth(1).click(); await page.waitForSelector(".lumi-day"); await wait(1200);
  const step3 = await page.locator('[data-lumi-step="3"]').ariaSnapshot();
  const days = [...step3.matchAll(/button "((?:pon|wt|śr|czw|pt|sob|niedz) \d+[^"]*)"/g)].map((m) => m[1]);
  const weekList = step3.match(/list "([^"]+)"/)?.[1] || "";
  log(days.length === 7 && /\d+.*(stycznia|lutego|marca|kwietnia|maja|czerwca|lipca|sierpnia|września|października|listopada|grudnia)/.test(weekList), "czytnik: dni czytane widocznym tekstem, miesiąc w nazwie listy", `dzień: „${days[0] || "brak"}”, lista: „${weekList}”`);
  await page.getByRole("button", { name: /Następny tydzień/ }).click(); await wait(1200); await page.getByRole("button", { name: /Następny tydzień/ }).click(); await wait(1200);
  await page.locator(".lumi-day:not([disabled])").first().click(); await page.waitForSelector(".lumi-slot"); await wait(300);
  await page.locator(".lumi-slot").nth(2).click(); await page.locator(".lumi-bar .lumi-btn").click(); await page.waitForSelector(".lumi-form", { state: "visible" }); await wait(500);
  const step4 = await page.locator('[data-lumi-step="4"]').ariaSnapshot();
  log(!/Nie wypełniaj/.test(step4), "czytnik: pole-pułapka na boty ukryte", "pole „Nie wypełniaj” nie występuje w drzewie dostępności");
  const boxes = [...step4.matchAll(/(?:textbox|checkbox) "([^"]+)"/g)].map((m) => m[1]);
  log(boxes.slice(0, 4).every((b) => b.length < 20) && (step4.match(/Zgadzam się/g) || []).length === 1, "czytnik: pola z krótką nazwą, zgoda raz", `pola: ${boxes.slice(0, 4).join(" | ")}`);
  const home = await (async () => { await page.goto(`${BASE}/`); await page.waitForLoadState("networkidle"); return page.locator(".lumi-hero").ariaSnapshot(); })();
  log(!/img "/.test(home), "czytnik: zdjęcie-ozdoba bez opisu", "zdjęcie na stronie głównej jest pominięte przez czytnik (nagłówek niesie treść)");
  await ctx.close();
}

const browser = await chromium.launch({ executablePath: CHROME, headless: true });
try { await keyboardFlow(browser); await panelFocus(browser); await reflow(browser); await ariaTree(browser); } finally { await browser.close(); }
writeFileSync(join(OUT, "wyniki.json"), JSON.stringify({ date: new Date().toISOString().slice(0, 10), findings }, null, 2));
console.log(`\nZnalezisk: ${findings.length}. Zapis: docs/audit/a11y-manual/`);
process.exit(findings.length ? 1 : 0);
