# Wdrożenie A5 (Lumi Cloud) na serwer demo (runbook)

Stan: **wdrożone 2026-12-14**: https://lumi-cloud.lukaszzychal.dev (przebieg niżej). Stripe (krok 6) czeka na autora: do tego czasu Checkout jest wyłączony z notką dla administratora. Serwer: wspólny serwer demo (alias `portfolio-demo`), ten sam co A2 i A3. Zmiany na serwerze, w DNS, Caddy i Stripe tylko po wyraźnej zgodzie autora.

## Co gdzie działa
| Element | Rozwiązanie |
|---|---|
| Adres | https://lumi-cloud.lukaszzychal.dev, Caddy (`server/lumi-cloud.caddy`), HTTPS automatycznie |
| Kod | `/srv/apps/lumi-cloud` (zawartość katalogu `cloud/` bez `vendor/`, `node_modules/`, `.env`); obraz budowany na serwerze (`docker compose build`, etap `production` w `docker/Dockerfile`) |
| Kontenery | `app` (nginx + php-fpm, sieć `proxy`), `queue`, `scheduler`, `postgres`, `redis`, `mailpit`; szczegóły i limity pamięci w ADR 0009 |
| Pamięć | limity razem ok. 1,25 GB; zmierzone w spoczynku ok. 250 MB; budowa obrazu chwilowo ok. 1 GB |
| Sekrety | `.env` z `server/make-env.sh` (losowe `APP_KEY`, hasło bazy, hasło Redis, hasło prywatnego admina platformy; prawa 600; nic nie jest wypisywane). Klucze testowe Stripe wpisuje autor edytorem na serwerze; nigdy w repo ani w czacie |
| Płatności | Stripe **tylko w trybie testowym**; klucz inny niż `sk_test_`/`pk_test_` wyłącza Checkout i portal, webhook odpowiada 403 |
| Webhook | `https://lumi-cloud.lukaszzychal.dev/stripe/webhook`, zdarzenia: `customer.subscription.created/updated/deleted`, `customer.updated`, `customer.deleted`, `invoice.payment_succeeded`, `invoice.payment_action_required` |
| SMS | bramka `sandbox`: wiadomości tylko w „Skrzynce SMS (demo)” w aplikacji |
| Maile | Mailpit tylko na `127.0.0.1:8028` (podgląd: `ssh -L 8028:127.0.0.1:8028 portfolio-demo`); nic nie wychodzi na zewnątrz |
| Zadania w tle | `scheduler` co 5 min kolejkuje przypomnienia, `queue` wysyła je i robi eksporty CSV |
| Konta demo | przyciski na `/logowanie` (4 role); panel platformy `/admin`: `platforma@lumi-cloud.test` / `lumi-demo` (tylko odczyt) |
| Reset | `server/demo-reset.sh` co noc o 3:00 (`lumi:demo-reset`: świeży schemat i dane z datami od dziś, pusty Redis, brak plików eksportu, pusta skrzynka Mailpit) |

## Kroki
1. Lokalnie: `make lint test`, `make e2e a11y crawl`, `make audit` (wyniki w `docs/audit/`).
2. DNS (Cloudflare): rekord A `lumi-cloud` na adres serwera demo, tylko DNS, bez proxy (Caddy sam wystawia certyfikat).
3. Na serwerze: katalog `/srv/apps/lumi-cloud` (właściciel `deploy`). Sprawdzić wolny port `8028` na `127.0.0.1`, sieć `docker network inspect proxy`, wolną pamięć (`free -m`, potrzeba ok. 1,3 GB zapasu) i dysk (obraz ok. 760 MB + baza).
4. Skopiować zawartość `cloud/` (bez `vendor/`, `node_modules/`, `.env`, `storage/logs/*`). Z Maca: pliki z gita, bez metadanych macOS (inaczej przy każdym pliku powstaje `._plik`):
   ```sh
   cd cloud && COPYFILE_DISABLE=1 git ls-files -z | tar --null -T - -czf - | ssh portfolio-demo 'tar -C /srv/apps/lumi-cloud -xzf -'
   ```
5. `server/install.sh`: tworzy `.env`, buduje obraz, uruchamia kontenery, robi reset demo i sprawdza `/up`, `/logowanie`, `/robots.txt`.
6. Stripe (tryb testowy, konto sandbox autora): autor wpisuje do `.env` na serwerze `STRIPE_KEY` (`pk_test_…`) i `STRIPE_SECRET` (`sk_test_…`) edytorem. Potem `server/stripe-sandbox.sh` (wymaga `jq`): przez `scripts/stripe-prices.sh`, tego samego co lokalne `make stripe-prices`, znajduje albo zakłada 3 ceny miesięczne (lookup key `lumi_cloud_<plan>_monthly`, PLN), zakłada endpoint webhooka z listą zdarzeń z tabeli, zapisuje id cen i sekret webhooka do `.env` bez wypisywania i odtwarza kontenery. Klucz idzie do Stripe przez stdin, nie w argumentach procesu.
7. Plik `server/lumi-cloud.caddy` do `/srv/proxy/sites/`, `caddy validate`, przeładowanie Caddy.
8. Wpis w `/etc/demo-reset/projects.conf` (kopia poprzedniej wersji obok):
   ```
   lumi-cloud|/srv/apps/lumi-cloud|server/demo-reset.sh
   ```
   Próbny reset: `server/demo-reset.sh` (ok. 6 s).
9. Weryfikacja na żywo: 200 i certyfikat; `noindex` w nagłówku i w meta; nagłówki (CSP z nonce, `X-Frame-Options: DENY` raz, HSTS); `/.env` zwraca 403; logowanie każdą z 4 ról; rezerwacja w kalendarzu i odmowa podwójnej; ruch magazynowy; eksport CSV (kolejka) i powiadomienie; Skrzynka SMS; Checkout kartą 4242 4242 4242 4242 kończy się zmianą planu po webhooku (Stripe pokazuje odpowiedzi 200); `npx playwright test --project=e2e --project=a11y` z `LUMI_URL=https://lumi-cloud.lukaszzychal.dev`; Lighthouse mobile.
10. Po wdrożeniu: adres w monitoringu (`URLS` w `demo-uptime.yml` w Portfolio360); README repo i hub (koordynator); karta na stronie autora; zrzuty do galerii portfolio.

## Wdrożenie (2026-12-14)
- Krok 1: Pint, Larastan, vue-tsc, Pest 232, Vitest 15, e2e 40, crawl 4, axe 125 stanów bez naruszeń; `composer audit` i `npm audit` czyste; gitleaks wskazał hasło testowe w `TeamTest.php` (fałszywy alarm, teraz generowane w teście; zostaje w historii gita).
- Krok 2: rekord A `lumi-cloud` → 156.67.101.245, tylko DNS. Lokalny resolver dostawcy trzymał jeszcze ok. 30 min odpowiedź „brak nazwy” (minimum SOA 1800 s); testy z Maca szły w tym czasie z przypiętym adresem.
- Kroki 3–5: 7,7 GB wolnej pamięci, 168 GB dysku, port 8028 wolny, sieć `proxy` jest; `install.sh` przeszedł (`.env` z prawami 600), reset demo na serwerze 16–25 s (lokalnie 5 s).
- Krok 6 (Stripe): pominięty, czeka na autora (niżej).
- Krok 7: `caddy validate` przed przeładowaniem (w tym samym czasie przybył plik A4 `lumi-aplikacja.caddy`), certyfikat Let's Encrypt wydany od razu; A2 i A3 dalej zwracają 200.
- Krok 8: wpis w `projects.conf` (kopia `projects.conf.bak-2026-12-14`), próbny reset przeszedł.
- Krok 9: 200 i ważny certyfikat; `X-Robots-Tag: noindex, nofollow` i meta robots; CSP z nonce, `X-Frame-Options: DENY` raz, HSTS; `/.env` 403, nieznany adres 404, webhook bez kluczy 403; 4 role i panel `/admin` w obu trybach kolorów sprawdzone w przeglądarce przy 390 i 1440 px; e2e i axe na żywym adresie: axe 125/125, e2e 39/39 po świeżym resecie (40. test, „sesja sprzed resetu”, resetuje lokalny Docker, więc sprawdzony ręcznie resetem na serwerze; dane demo zmienione przez testy wracają po resecie); stara sesja po resecie kończy się na `/logowanie` z przyciskami ról.

### Krok 6 dla autora (Stripe, tryb testowy)
1. `ssh portfolio-demo`, potem `cd /srv/apps/lumi-cloud` i edytorem (`nano .env`) wpisać `STRIPE_KEY=pk_test_…` i `STRIPE_SECRET=sk_test_…` z panelu Stripe w trybie testowym (Developers → API keys). Klucze nie trafiają do czatu ani do gita.
2. `bash server/stripe-sandbox.sh` (wymaga `jq` na serwerze): zakłada albo znajduje 3 ceny (Start, Salon, Sieć), endpoint webhooka `https://lumi-cloud.lukaszzychal.dev/stripe/webhook`, zapisuje id cen i sekret webhooka do `.env` bez wypisywania i odtwarza kontenery.
3. Sprawdzić: zalogować się jako „Właścicielka sieci”, „Abonament”, „Opłać ten plan” (demo jest na planie Sieć w okresie próbnym), karta `4242 4242 4242 4242`; po powrocie plan się zmienia, a w Stripe (Developers → Webhooks) odpowiedzi to 200.

## Aktualizacja
Skopiować nowe pliki, potem `server/update.sh`: oznacza bieżący obraz jako `lumi-cloud-app:previous`, buduje nowy, odtwarza `app`, `queue`, `scheduler`, robi reset demo (schemat mógł się zmienić) i sprawdza strony.

## Wycofanie
- Poprzednia wersja kodu: `IMAGE_TAG=previous docker compose up -d --no-build --wait app queue scheduler`, potem `server/demo-reset.sh` (schemat poprzedniej wersji). Sprawdzone w próbie generalnej.
- Całe demo: usunąć `/srv/proxy/sites/lumi-cloud.caddy`, przeładować Caddy (inne dema działają dalej), `docker compose stop` w katalogu projektu, wpis usunąć z `/etc/demo-reset/projects.conf`, endpoint webhooka w Stripe wyłączyć.

## Próba generalna (2026-12-10, lokalnie)
Kopia plików z gita w osobnym katalogu, osobny projekt Compose, `server/make-env.sh` (`.env` z prawami 600), `server/install.sh`:
- obraz `production` zbudowany w 75 s (760 MB), `lumi:demo-reset` 5,5 s, `/up`, `/logowanie`, `/robots.txt` zwracają 200;
- `php artisan about`: production, debug OFF; nieznany adres zwraca 404 bez śladu stosu; `/.env` zwraca 403;
- pamięć w spoczynku: app 64 MB, queue 66 MB, scheduler 65 MB, postgres 35 MB, redis 10 MB, mailpit 9 MB;
- `server/demo-reset.sh` i `server/update.sh` przeszły; wycofanie na `lumi-cloud-app:previous` zwróciło 200;
- plik Caddy przeszedł `caddy validate`.

Błędy znalezione w próbie (naprawione): seeder potrzebował Fakera, który był tylko w zależnościach deweloperskich; obraz `serversideup` dodawał własne `X-Frame-Options: SAMEORIGIN` i `Referrer-Policy` obok nagłówków aplikacji (teraz tylko aplikacja). Stripe bez kluczy: ekran „Abonament” pokazuje plan i limity, zmiana planu jest wyłączona (z krótką notką dla administratora); pełny Checkout lokalnie opisuje README, „Płatności testowe”, a na serwerze krok 9.
