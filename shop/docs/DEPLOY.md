# Wdrożenie A3 (sklep) na serwer demo (runbook)

Stan: **wdrożone 2026-12-06** (bez kluczy Stripe: płatności czekają na krok 6). A2 na serwerze zaktualizowane tego samego dnia (schemat 3, kopia poprzedniej wersji w `/srv/apps/lumi-rezerwacje.previous-*.2026-12-06`). Serwer: wspólny serwer demo (alias `portfolio-demo`), ten sam co A2. Wdrożenie, DNS, Caddy i zmiany w Stripe tylko po wyraźnej zgodzie autora.

## Co gdzie działa
| Element | Rozwiązanie |
|---|---|
| Adres | https://lumi-sklep.lukaszzychal.dev, Caddy (`server/lumi-sklep.caddy`), HTTPS automatycznie |
| Kod | `/srv/apps/lumi-sklep`; `make release` buduje `build/lumi-shop` oraz `build/a2/` (wtyczka i motyw A2, mu-pluginy, konfiguracja PHP i Apache), bo na serwerze nie ma `../bookings` |
| Sekrety | `.env` z `server/make-env.sh` (losowe hasła, sekret kart podarunkowych, prawa 600). Klucze testowe Stripe i sekret webhooka wpisuje autor edytorem na serwerze; nigdy w repo ani w czacie |
| Płatności | Stripe **tylko w trybie testowym**; wtyczka wyłącza bramkę dla klucza innego niż `sk_test_`/`pk_test_` |
| Webhook | Endpoint testowy `https://lumi-sklep.lukaszzychal.dev/?wc-api=wc_stripe` w Stripe (zdarzenia jak w `scripts/stripe-listen.sh`) |
| Maile | Mailpit tylko na `127.0.0.1:8026` (podgląd przez tunel SSH); nic nie wychodzi na zewnątrz |
| Zadania w tle | kontener `cron` co minutę (`DISABLE_WP_CRON`): przypomnienia, „Dziękujemy za wizytę”, kolejka WooCommerce |
| Konto demo | `demo` / `lumi-demo`: panel wizyt, zamówienia sklepu (bez danych kontaktowych), karty podarunkowe |
| Reset | `server/demo-reset.sh` co noc o 3:00, złoty stan w `/srv/demo-golden/lumi-sklep`; po resecie wizyty demo na bieżący tydzień i świeża historia ceny promocji |

## Kroki
1. Lokalnie: `make lint test`, testy e2e z `tests/e2e/` (lista w `docs/audit/AUDIT-2026-12-06.md`), `make audit`, potem `make release`.
2. DNS (Cloudflare): rekord A `lumi-sklep` na adres serwera demo, tylko DNS, bez proxy.
3. Na serwerze: katalogi `/srv/apps/lumi-sklep` i `/srv/demo-golden/lumi-sklep` (właściciel `deploy`). Sprawdzić wolny port `8026` na `127.0.0.1` i wolne miejsce na dysku (drugi WordPress z bazą, ok. 1 GB).
4. Skopiować `docker-compose*.yml`, `scripts/`, `server/`, `theme/`, `build/` i pusty katalog `plugins/lumi-shop/`.
5. `server/install.sh` (tworzy `.env`, instaluje WordPress, WooCommerce, Stripe w przypiętych wersjach, katalog, strony, konto demo, zapisuje złoty stan).
6. Stripe (tryb testowy, konto LuzCode sandbox): autor wpisuje do `.env` na serwerze `STRIPE_TEST_PUBLISHABLE_KEY` i `STRIPE_TEST_SECRET_KEY` (edytorem, nie w czacie). Potem `server/stripe-webhook.sh`: zakłada endpoint webhooka na adres z tabeli (zdarzenia jak w `scripts/stripe-listen.sh`), zapisuje jego sekret do `.env` bez wypisywania, restartuje kontenery i zapisuje złoty stan. Klucz idzie do Stripe przez stdin, nie w argumentach procesu.
7. Plik Caddy do `/srv/proxy/sites/`, sprawdzenie konfiguracji, przeładowanie Caddy.
8. Wpis w `/etc/demo-reset/projects.conf` (wzór z A2), próbny reset.
9. Weryfikacja na żywo: 200 i certyfikat; `noindex` i nagłówek `X-Robots-Tag`; nagłówki bezpieczeństwa (CSP pozwala tylko na Stripe w koszyku i zamówieniu); płatność kartą 4242 i BLIKIEM 123456 kończy się stroną potwierdzenia i mailem w Mailpit; webhook w Stripe ma odpowiedzi 200; paczkomat; karta podarunkowa i jej użycie przy rezerwacji; odstąpienie online; konto demo; Lighthouse i axe na telefonie.
10. Po wdrożeniu: adres w monitoringu; README repo (wiersz A3: link `lumi-sklep` zamiast „not deployed yet”, krok „Try it” ze sklepem); hub `lumi.lukaszzychal.dev` (etap 03 „Gotowe”, tekst niżej); karta na stronie autora; zrzuty do galerii portfolio.

### Tekst etapu 03 w hubie (do wstawienia po wdrożeniu)
- PL: „Kosmetyki polecane przy fotelu, z kartą od fryzjerki, zestawami, paczkomatami i kartą podarunkową na usługi. Płatność kartą lub BLIKIEM tylko w trybie testowym (karta 4242 4242 4242 4242, BLIK 123456). Własna wtyczka do WooCommerce. Dane wracają do początku codziennie o 3:00.” Link: „Zobacz sklep”.
- EN: “The cosmetics the salon recommends at the chair, with the stylist's note, sets, parcel lockers and a gift card for services. Card or BLIK payments in test mode only (card 4242 4242 4242 4242, BLIK 123456). A custom WooCommerce plugin. The data resets daily at 3:00. The site is in Polish.” Link: “View the shop”.

## Aktualizacja
`server/demo-reset.sh` (czysty stan), `make release` lokalnie i skopiowanie plików, `docker compose up -d --force-recreate --wait`, `server/snapshot.sh`, sprawdzenie strony. Po usunięciu i ponownym wgraniu katalogu w `build/` kontenery trzeba odtworzyć (`--force-recreate`), bo trzymają podpięty stary katalog. Tabele wtyczki (karty podarunkowe, odstąpienia) i schemat A2 aktualizują się same przy pierwszym żądaniu (`maybeUpgrade`).

## Wycofanie
Usunąć plik Caddy i przeładować Caddy (sklep znika, inne dema działają), potem `docker compose stop` w katalogu projektu. Endpoint webhooka w Stripe wyłączyć.

## Próba generalna (2026-12-06, lokalnie)
Osobny projekt Compose z nakładką serwerową, świeża baza: `server/install.sh` przeszedł; strony `/`, `/sklep/`, `/karta-podarunkowa/`, `/odstapienie/`, `/regulamin/`, `/rezerwacja/` zwracają 200; brak adresów `http://` w HTML; `noindex` obecny; `.env` i złoty stan mają 600; reset usunął zmianę gościa, zostawił kod WITAJ10 i konto demo; kontener cron wykonuje zadania (pierwsza minuta przed skopiowaniem plików WordPressa jest teraz pomijana). Bez kluczy Stripe bramka jest wyłączona, więc płatności sprawdza się dopiero na serwerze (krok 9).
