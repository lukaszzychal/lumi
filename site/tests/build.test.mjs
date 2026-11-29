import { test } from "node:test";
import assert from "node:assert/strict";
import { execSync } from "node:child_process";
import { existsSync, readFileSync } from "node:fs";

const read = (p) => readFileSync(p, "utf8");
const h1Count = (html) => (html.match(/<h1[ >]/g) ?? []).length;

test("build domyślny: noindex, PL i EN, brak danych strukturalnych i sitemap", () => {
  execSync("npx astro build", { stdio: "pipe", env: { ...process.env, ALLOW_INDEXING: "false" } });
  const pl = read("dist/index.html");
  const en = read("dist/en/index.html");
  assert.match(pl, /<html lang="pl"/);
  assert.match(en, /<html lang="en"/);
  for (const html of [pl, en]) {
    assert.match(html, /name="robots" content="noindex, nofollow"/);
    assert.doesNotMatch(html, /application\/ld\+json/);
    assert.equal(h1Count(html), 1);
  }
  assert.equal(existsSync("dist/sitemap-index.xml"), false);
  assert.match(read("dist/robots.txt"), /Disallow: \//);
  assert.ok(existsSync("dist/polityka-prywatnosci/index.html"));
  assert.ok(existsSync("dist/en/privacy-policy/index.html"));
});

test("treść: PL i EN nie mieszają języków w nagłówku, przełącznik języka działa", () => {
  const pl = read("dist/index.html");
  const en = read("dist/en/index.html");
  assert.match(pl, /Dobre włosy nie potrzebują dramatu/);
  assert.doesNotMatch(pl, /Good hair doesn/);
  assert.match(en, /Good hair doesn.t need drama/);
  assert.doesNotMatch(en, /Dobre włosy nie potrzebują/);
  assert.match(pl, /aria-current="page"/);
  assert.match(pl, /aria-label="EN, English"/);
  assert.match(pl, /href="\/en\/"[^>]*hreflang="en"/);
  assert.match(en, /href="\/"[^>]*hreflang="pl"/);
});

test("stopka linkuje do huba projektu Lumi (PL i EN)", () => {
  assert.match(read("dist/index.html"), /href="https:\/\/lumi\.lukaszzychal\.dev\/"[^>]*>Wszystkie etapy projektu Lumi/);
  assert.match(read("dist/en/index.html"), /href="https:\/\/lumi\.lukaszzychal\.dev\/en\/"[^>]*>All stages of the Lumi project/);
});

test("baner demo i 404 istnieją", () => {
  assert.match(read("dist/index.html"), /Strona demonstracyjna/);
  assert.match(read("dist/en/index.html"), /Demo website/);
  assert.ok(existsSync("dist/404.html"));
});

test("a11y/mobile podstawy: viewport, skip link, bez zewnętrznych fontów i skryptów, alt przy obrazach", () => {
  for (const f of ["dist/index.html", "dist/en/index.html"]) {
    const html = read(f);
    assert.match(html, /name="viewport" content="width=device-width, initial-scale=1"/);
    assert.match(html, /class="skip" href="#tresc"/);
    assert.doesNotMatch(html, /fonts\.googleapis|fonts\.gstatic|cdn\.tailwindcss|googleusercontent|material-symbols/i);
    assert.doesNotMatch(html, /<script[^>]+src="https?:/, "brak zewnętrznych skryptów");
    assert.doesNotMatch(html, /<script(?![^>]*\bsrc=)[^>]*>/, "brak skryptów inline (CSP script-src self)");
    const imgs = html.match(/<img[^>]*>/g) ?? [];
    assert.ok(imgs.length >= 7, "oczekiwano obrazów hero + galeria");
    for (const img of imgs) assert.match(img, /alt="[^"]+"/, "każdy obraz ma niepusty alt");
  }
});

test("build indeksowalny (flaga): JSON-LD HairSalon, canonical, hreflang, sitemap, robots", () => {
  execSync("npx astro build --outDir dist-indexable", {
    stdio: "pipe",
    env: { ...process.env, ALLOW_INDEXING: "true", SITE_URL: "https://lumi.example.dev" },
  });
  const pl = read("dist-indexable/index.html");
  const en = read("dist-indexable/en/index.html");
  assert.doesNotMatch(pl, /noindex/);
  assert.match(pl, /rel="canonical" href="https:\/\/lumi\.example\.dev\/"/);
  assert.match(en, /rel="canonical" href="https:\/\/lumi\.example\.dev\/en\/"/);
  for (const html of [pl, en]) {
    assert.match(html, /hreflang="pl" href="https:\/\/lumi\.example\.dev\/"/);
    assert.match(html, /hreflang="en" href="https:\/\/lumi\.example\.dev\/en\/"/);
    assert.match(html, /hreflang="x-default"/);
    const ld = JSON.parse(html.match(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/)[1]);
    assert.equal(ld["@type"], "HairSalon");
    assert.ok(!("aggregateRating" in ld) && !("review" in ld), "fikcyjne opinie nie trafiają do JSON-LD");
  }
  assert.ok(existsSync("dist-indexable/sitemap-index.xml"));
  assert.match(read("dist-indexable/robots.txt"), /Allow: \//);
});

test("mapa: ładowana dopiero po kliknięciu, linki do trasy, CSP, brak geo w JSON-LD dla przykładowego punktu", () => {
  for (const f of ["dist/index.html", "dist/en/index.html"]) {
    const html = read(f);
    assert.doesNotMatch(html, /<iframe/, "ramka mapy nie może być w HTML przy wejściu");
    assert.match(html, /data-map-load/);
    assert.match(html, /google\.com\/maps\/dir\/\?api=1&(amp;)?destination=52\.2319,21\.0067/);
    assert.match(html, /maps\.apple\.com\/\?daddr=52\.2319,21\.0067/);
    assert.match(html, /openstreetmap\.org\/directions\?to=52\.2319%2C21\.0067/);
    assert.match(html, /data-src="https:\/\/www\.openstreetmap\.org\/export\/embed\.html\?bbox=/);
  }
  assert.match(read("public/_headers"), /frame-src https:\/\/www\.openstreetmap\.org/);
  const ld = JSON.parse(read("dist-indexable/index.html").match(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/)[1]);
  assert.ok(!("geo" in ld), "przykładowe współrzędne nie trafiają do JSON-LD");
});
