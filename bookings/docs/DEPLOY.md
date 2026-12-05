# Wdrożenie A2 na serwer demo (runbook)

Stan: **wdrożone 2026-11-29**. Serwer: wspólny serwer demo (alias `portfolio-demo`).

## Co gdzie działa
| Element | Rozwiązanie |
|---|---|
| Adres | https://lumi-rezerwacje.lukaszzychal.dev, Caddy (`server/lumi-rezerwacje.caddy`), HTTPS automatycznie |
| Kod | `/srv/apps/lumi-rezerwacje`, wtyczka z `make release` (bez testów i zależności deweloperskich) |
| Sekrety | `.env` na serwerze z `server/make-env.sh` (losowe, uprawnienia 600), nigdy w repo |
| Maile | Mailpit tylko na `127.0.0.1` (podgląd przez tunel SSH); nic nie wychodzi na zewnątrz |
| Konto demo | `demo` / `lumi-demo`: tylko panel wizyt, telefony zamaskowane |
| Reset | `server/demo-reset.sh` co noc o 3:00, złoty stan w `/srv/demo-golden/lumi-rezerwacje` |
| Przypomnienia | WP-Cron co godzinę; ruch zapewnia monitoring co godzinę |

## Kroki
1. Lokalnie: `make lint test panel-test e2e race reminders a11y`, potem `make release`.
2. DNS (Cloudflare): rekord A `lumi-rezerwacje` na adres serwera demo, tylko DNS, bez proxy.
3. Na serwerze: katalogi `/srv/apps/lumi-rezerwacje` i `/srv/demo-golden/lumi-rezerwacje` (właściciel `deploy`). Sprawdzić wolny port `8025` na `127.0.0.1`.
4. Skopiować `docker-compose*.yml`, `docker/`, `theme/`, `scripts/`, `server/`, `build/lumi-booking/` i pusty katalog `plugins/lumi-booking/`.
5. `server/install.sh`.
6. Plik Caddy do `/srv/proxy/sites/`, sprawdzenie konfiguracji i przeładowanie Caddy.
7. Wpis w `/etc/demo-reset/projects.conf` (wzór: `ops/demo-reset/projects.conf.example`), próbny reset.
8. Weryfikacja na żywo: 200, certyfikat, `noindex`, nagłówki, rezerwacja i odwołanie, konto demo, Lighthouse.
9. Potem: adres w monitoringu, hub (etap 2 „Gotowe”), karta na stronie autora.

## Aktualizacja
`server/demo-reset.sh` (czysty stan), skopiowanie plików, `docker compose up -d --wait`, `server/snapshot.sh`, sprawdzenie strony.

Gdy zmienia się schemat bazy (`Schema::VERSION`), wtyczka sama go uaktualnia przy pierwszym żądaniu (`maybeUpgrade`, `dbDelta`). Kolejność, żeby złoty stan miał nowy schemat:
1. `server/demo-reset.sh`, skopiowanie plików, `docker compose up -d --wait`.
2. `docker compose run --rm wpcli eval 'Lumi\Booking\Wp\Schema::maybeUpgrade();'` i sprawdzenie kolumn (`wp db query "SHOW COLUMNS FROM wp_lumi_bookings"`).
3. `docker compose run --rm wpcli cron event list` (zadania `lumi_send_reminders` i `lumi_send_follow_ups` co godzinę).
4. `server/snapshot.sh` (nowy złoty stan), sprawdzenie strony.

Aktualizacja do schematu 3 (mail „Dziękujemy za wizytę”, 2026-12): kolumna `followup_utc` i indeks `status_end`. Po wdrożeniu: `wp lumi send-follow-ups` raz ręcznie (wizyty demo z ostatnich 48 godzin dostaną mail do Mailpit), podgląd wiadomości po rezerwacji ma 4 zakładki. Wycofanie: poprzednia wtyczka działa z nową kolumną (nie czyta jej), więc wystarczy przywrócić pliki.

## Wycofanie
Usunąć plik Caddy i przeładować Caddy (strona znika, inne dema działają), potem `docker compose stop` w katalogu projektu.

## Próba generalna (2026-11-28, lokalnie, powtórzona po dodaniu bloga)
Osobny projekt Compose, świeża baza: instalacja przeszła; strony 200; brak adresów `http://`; limit rezerwacji liczy prawdziwy adres odwiedzającego z `X-Forwarded-For`; po resecie 48 wizyt demo, rezerwacja gościa i maile zniknęły; `.env` i złoty stan mają 600; Caddyfile poprawny. Wdrożenie na serwer wykonano 2026-11-29 według kroków wyżej.
