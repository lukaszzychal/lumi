import { test } from "node:test";
import assert from "node:assert/strict";
import { execSync } from "node:child_process";
import { readFileSync, existsSync, rmSync } from "node:fs";

const read = (p) => readFileSync(p, "utf8");

test("domyślny build: noindex, robots Disallow, baner demo, PL i EN", () => {
  for (const f of ["dist/index.html", "dist/en/index.html", "dist/404.html"]) {
    const h = read(f);
    assert.match(h, /name="robots" content="noindex, nofollow"/, f);
    assert.match(h, /Demo:/, f + " baner demo");
    assert.doesNotMatch(h, /rel="canonical"/, f);
  }
  assert.match(read("dist/robots.txt"), /Disallow: \//);
  assert.match(read("dist/index.html"), /<html lang="pl"/);
  assert.match(read("dist/en/index.html"), /<html lang="en"/);
});

test("treść: pięć etapów, link do wizytówki, rozdział od „Projektów” autora", () => {
  const pl = read("dist/index.html");
  assert.equal((pl.match(/<li class="grid/g) ?? []).length, 5);
  assert.match(pl, /href="https:\/\/lumi-wizytowka\.lukaszzychal\.dev\/"/);
  assert.match(pl, /href="https:\/\/lumi-rezerwacje\.lukaszzychal\.dev\/"[^>]*>Zobacz rezerwacje/);
  assert.match(pl, /nie realizacja dla klienta/);
  assert.match(read("dist/en/index.html"), /not client work/);
});

test("dostępność i CSP: skip link, h1, przełącznik języka, brak skryptów inline", () => {
  for (const f of ["dist/index.html", "dist/en/index.html"]) {
    const h = read(f);
    assert.match(h, /class="skip"/);
    assert.equal((h.match(/<h1[ >]/g) ?? []).length, 1, f);
    assert.match(h, /aria-current="page"/);
    assert.doesNotMatch(h, /<script(?![^>]*src=)[^>]*>/, f + " bez inline script");
  }
  assert.ok(existsSync("dist/_headers"));
  assert.match(read("dist/_headers"), /X-Robots-Tag: noindex/);
});

test("build indeksowalny: canonical, hreflang, sitemap", () => {
  rmSync("dist-indexable", { recursive: true, force: true });
  execSync("ALLOW_INDEXING=true npx astro build --outDir dist-indexable", { stdio: "pipe" });
  const h = read("dist-indexable/index.html");
  assert.match(h, /rel="canonical" href="https:\/\/lumi\.lukaszzychal\.dev\/"/);
  assert.match(h, /hreflang="en"/);
  assert.doesNotMatch(h, /name="robots"/);
  assert.ok(existsSync("dist-indexable/sitemap-index.xml"));
});
