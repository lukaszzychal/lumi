# Wdrożenie: Studio Lumi A1 v2 na Cloudflare Pages

Stan (2026-10-29): **wdrożone** na lumi-wizytowka.lukaszzychal.dev (projekt Pages, domena, CNAME). Bramka 2 (ADR) i zdjęcia zaakceptowane przez autora. Hosting: Cloudflare Pages (konto `<cloudflare-account>`, strefa `lukaszzychal.dev`). Główna strona autora zostaje na swoim hostingu; zmieniamy tylko subdomenę `lumi-wizytowka` (`lumi.lukaszzychal.dev` zostaje wolne na hub projektu Lumi).

## Docelowa konfiguracja
| Element | Wartość |
|---|---|
| Projekt Pages | `lumi-wizytowka` (Direct Upload, bez łączenia z Git) |
| Adres | `https://lumi-wizytowka.lukaszzychal.dev` (+ `lumi-wizytowka.pages.dev`) |
| Build | `ALLOW_INDEXING=false SITE_URL=https://lumi-wizytowka.lukaszzychal.dev npm run build` → `dist/` |
| Indeksowanie | **wyłączone** (meta `noindex`, `robots.txt` Disallow, nagłówek `X-Robots-Tag` w `public/_headers`) |
| Nagłówki | `public/_headers` trafia do `dist/_headers` (CSP z `frame-src` dla OpenStreetMap, HSTS itd.) |

## Kroki (zmiany na koncie wymagają zgody autora; kod pokazany do przeglądu)
1. **Utworzenie projektu Pages** (API przez MCP albo `wrangler`):
   `POST /accounts/<account-id>/pages/projects` z `{ "name": "lumi-wizytowka", "production_branch": "main" }`.
2. **Wgranie plików** (robi autor, bo wymaga logowania): `npx wrangler login`, potem `make deploy`
   (czyli build + `npx wrangler pages deploy dist --project-name lumi-wizytowka --branch main`).
3. **Domena własna projektu:** `POST /accounts/…/pages/projects/lumi-wizytowka/domains` z `{ "name": "lumi-wizytowka.lukaszzychal.dev" }`.
4. **DNS:** `POST /zones/<zone-id>/dns_records` z
   `{ "type": "CNAME", "name": "lumi-wizytowka", "content": "lumi-wizytowka.pages.dev", "proxied": true }`.
   Nie dotyka rekordów głównej domeny, `www` ani poczty (MX/SPF/DKIM/DMARC).

## Po wdrożeniu (weryfikacja)
- `curl -sI https://lumi-wizytowka.lukaszzychal.dev/` : status 200, nagłówki z `_headers` (CSP, HSTS, `X-Robots-Tag: noindex, nofollow`).
- W przeglądarce: PL i EN, przełącznik języka, **mapa po kliknięciu** (sprawdzenie, że CSP nie blokuje ramki OpenStreetMap; konsola bez błędów CSP), linki tras.
- securityheaders.com / Mozilla Observatory (cel A/A+), PageSpeed Insights mobile (cel ≥ 95), `make perf URL=https://lumi-wizytowka.lukaszzychal.dev/`.
- Wpis w Uptime Kuma (G1), jeśli jest postawiony.

## Wycofanie
Usunięcie rekordu CNAME `lumi-wizytowka` i projektu Pages; główna domena i poczta nie są dotknięte.

## Ryzyka
- Licencja obrazów ze Stitcha nie została zweryfikowana (autor zaakceptował zdjęcia; ryzyko prawne po stronie autora, dlatego `noindex` i baner „demo”).
- Nazwa projektu `lumi-wizytowka` może być zajęta globalnie jako `*.pages.dev` (wtedy API zwróci błąd; wybierzemy inną).
