# Wdrożenie A4 na serwer demo (runbook)

Stan: **wdrożone 2026-12-14** na serwerze demo (alias `portfolio-demo`), za zgodą autora. https://lumi-aplikacja.lukaszzychal.dev

## Co gdzie działa
| Element | Rozwiązanie |
|---|---|
| Adres | https://lumi-aplikacja.lukaszzychal.dev, publiczny Caddy (`server/lumi-aplikacja.caddy`), HTTPS automatycznie |
| Aplikacja | statyczny build Nuxt (`build/site`) w małym kontenerze Caddy `lumi-aplikacja-web-1` (`docker-compose.server.yml`, `server/Caddyfile.app`, limit 64 MB RAM), bez publikowanych portów |
| API | `/wp-json/lumi-client/*` z tego samego adresu, przekazywane do `lumi-rezerwacje-wordpress-1:80` (ADR 0002); reszta `/wp-json/` zwraca 404 |
| Wtyczka | `build/lumi-client` (z `make release`) montowana do WordPressa **A2** przez nakładkę `docker-compose.a2.yml` |
| Dane | tabele `wp_lumi_client_*` w bazie A2; historia wizyt to rezerwacje A2 |
| Sekrety | linie `LUMI_*` w `.env` A2 dopisuje `server/make-env.sh` (losowy sekret 32 bajty, para kluczy VAPID); nigdy w repo, uprawnienia 600 |
| Nagłówki | CSP z hashami skryptów inline z buildu (`build/csp.caddy`, bez `unsafe-inline`), `X-Robots-Tag: noindex`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, HSTS na wejściu |
| Maile z kodem | Mailpit A2 (nic nie wychodzi); demo pokazuje mail w aplikacji (`LUMI_CLIENT_DEMO=1`) |
| Push | jedyna rzecz, która wychodzi z serwera: zaszyfrowane powiadomienia do usług push przeglądarek (ADR 0005) |
| Reset | po resecie A2 o 3:00 `server/demo-reset.sh` przesuwa wizyty demo na daty względem dzisiaj |

## Co się zmienia w A2
1. `.env` A2: `COMPOSE_FILE` dostaje na końcu `:/srv/apps/lumi-aplikacja/docker-compose.a2.yml` oraz linie `A4_PLUGIN_DIR`, `LUMI_CLIENT_SECRET`, `LUMI_CLIENT_DEMO=1`, `LUMI_APP_URL=https://lumi-aplikacja.lukaszzychal.dev` (link z ekranu logowania panelu A2 do aplikacji), `LUMI_VAPID_*` (skrypt robi kopię `.env.bak-<data>`).
2. Kontener `lumi-rezerwacje-wordpress-1` zostaje odtworzony (`docker compose up -d`): dochodzi montowanie wtyczki i zmienne. Przerwa kilka sekund.
3. Wtyczka `lumi-client` aktywna; nowe tabele; konta demo `klientka@lumi.example` i `wlascicielka@lumi.example`; ok. 500 przeszłych wizyt `history*@example.invalid` z ostatnich 12 tygodni (statystyki) i 7 wizyt klientki demo. W panelu A2 przeszłe tygodnie przestają być puste; bieżący tydzień bez zmian (dalej `wp lumi demo-bookings`).
4. Kod A2 (już w tej gałęzi): akcja `lumi_booking_reminded` po wysłanym przypomnieniu. Rezerwacja z aplikacji korzysta z istniejącego `POST /lumi/v1/bookings` A2 wewnątrz WordPressa, bez zmian w A2. Wymaga wdrożenia nowej wersji wtyczki A2 (`make release` w `bookings/`, kroki z `bookings/docs/DEPLOY.md`, sekcja „Aktualizacja”).
5. Złoty stan A2 robimy od nowa po instalacji A4 (`server/snapshot.sh` w katalogu A2), żeby zawierał tabele A4.

## DNS
Rekord **A** `lumi-aplikacja` → adres serwera demo, **tylko DNS** (bez proxy Cloudflare), jak `lumi-rezerwacje`. Caddy sam wystawi certyfikat.

## Kroki
1. Lokalnie (w `app/`): `make up install`, `make test plugin-integration`, `make build e2e a11y`, `make lighthouse` (przy `make preview`), `make audit`, potem `make release` (oraz `make release` w `bookings/`).
2. A2: wdrożyć nową wtyczkę A2 według `bookings/docs/DEPLOY.md` („Aktualizacja”), sprawdzić rezerwację.
3. DNS: rekord A jak wyżej.
4. Na serwerze: katalog `/srv/apps/lumi-aplikacja` (właściciel `deploy`); skopiować `docker-compose.a2.yml`, `docker-compose.server.yml`, `server/`, `build/` (`build/site`, `build/csp.caddy`, `build/lumi-client`).
5. `server/install.sh` (dopisuje `.env` A2, odtwarza WordPress A2, aktywuje wtyczkę, zasiewa demo, uruchamia kontener web, robi złoty stan A2).
6. `server/lumi-aplikacja.caddy` do `/srv/proxy/sites/`, sprawdzenie konfiguracji (`caddy validate`) i przeładowanie Caddy.
7. Reset: w `/etc/demo-reset/projects.conf` **po** linii `lumi-rezerwacje` dopisać `lumi-aplikacja|/srv/apps/lumi-aplikacja|server/demo-reset.sh` (kopia pliku obok), próbny reset całości.
8. Weryfikacja na żywo: 200 i certyfikat, nagłówki (CSP, noindex), logowanie kodem i oba przyciski demo, odwołanie wizyty, wymiana punktów, powiadomienie testowe na Androidzie (Chrome) i iPhonie (po dodaniu do ekranu początkowego), offline, statystyki, Lighthouse mobile, A2 dalej działa (rezerwacja, panel).
   **Adres odwiedzającego (limity na IP):** kliknąć przycisk demo z telefonu (sieć komórkowa), potem `docker logs --tail 5 lumi-rezerwacje-wordpress-1`: przy `POST /wp-json/lumi-client/v1/auth/demo` ma być publiczny adres telefonu, nie `172.x`/`10.x`. Jeśli widać adres z sieci Dockera, limity liczą wszystkich razem: sprawdzić `trusted_proxies` w `server/Caddyfile.app` i `RemoteIPInternalProxy` w Apache A2 (musi obejmować sieć `proxy`).
9. Potem (koordynator): monitoring, hub (etap A4), karta na stronie autora.

## Aktualizacja
Skopiować nowy `build/`, potem `server/update.sh` (reset A2, `maybeUpgrade` schematu, dane demo, odtworzenie kontenera web, nowy złoty stan A2).

## Reset nocny
Kolejność ma znaczenie: najpierw A2 (`server/demo-reset.sh` A2 przywraca złoty stan całej bazy, w tym tabel A4), potem A4 (`server/demo-reset.sh` tutaj: czyści liczniki limitów i odtwarza wizyty demo z datami względem dzisiaj; bez tego „nadchodząca” wizyta demo po kilku dniach byłaby przeszła). Sesje, kody, wymienione nagrody i subskrypcje push gości znikają razem z bazą.

## Wycofanie
1. Usunąć `/srv/proxy/sites/lumi-aplikacja.caddy`, przeładować Caddy, `docker compose down` w `/srv/apps/lumi-aplikacja`.
2. W `.env` A2 przywrócić kopię `.env.bak-<data>`, `docker compose up -d` w katalogu A2 (WordPress bez wtyczki; brakującą wtyczkę WordPress sam wyłącza).
3. Przywrócić poprzedni złoty stan A2 lub zostawić tabele A4 (A2 ich nie czyta). Akcja `lumi_booking_reminded` i parametry kreatora nie przeszkadzają A2 bez A4.

## Próba lokalna (2026-12-10)
Kontener z `server/Caddyfile.app` uruchomiony lokalnie przy stosie A4 (`lumi-a4`, alias `lumi-rezerwacje-wordpress-1`): `/punkty` 200 z CSP i `noindex`, `/wp-json/lumi-client/v1/config` przechodzi do WordPressa, `/wp-json/lumi/v1/services` zwraca 404. Oba pliki Caddy przechodzą `caddy validate`. Skrypty serwerowe sprawdzone składniowo (`bash -n`); na serwerze nie były uruchamiane.

## Wdrożenie 2026-12-14
- A2: nowa wtyczka (4 pliki: `AvailabilityCalculator`, `CancellationPolicy`, `ReminderJob`, `Rest`; poza nimi serwer był równy `main`), reset, `up -d --wait`, nowy złoty stan; zadania cron `lumi_send_reminders` i `lumi_send_follow_ups` co godzinę.
- DNS: rekord A `lumi-aplikacja` → 156.67.101.245, tylko DNS. Certyfikat Let's Encrypt wystawiony przez Caddy.
- `server/install.sh`: `.env` A2 uzupełniony (kopia `.env.bak-2026-12-14`), wtyczka aktywna, dane demo (7 wizyt klientki, 488 wizyt historii), kontener `lumi-aplikacja-web-1` zdrowy, złoty stan A2 z tabelami A4.
- Caddy: `/srv/proxy/sites/lumi-aplikacja.caddy`, `caddy validate` przed przeładowaniem; inne pliki stron bez zmian.
- Reset: wpis `lumi-aplikacja` po `lumi-rezerwacje` (kopia `projects.conf.bak-2026-12-14`); próbny reset całości: glina, lumi-rezerwacje, lumi-aplikacja (12 s), lumi-sklep: wszystkie OK.
- Weryfikacja na żywo (Chromium, 390 i 1440 px): logowanie kodem (`klientka@lumi.example`, kod na ekranie), oba przyciski demo, historia, odwołanie wizyty, rezerwacja „Umów ponownie”, wymiana punktów, ekran powiadomień, eksport JSON, statystyki (4/8/12 tygodni), brak błędów w konsoli. Nagłówki: CSP z hashami, `X-Robots-Tag: noindex, nofollow` (także w API), meta `robots`, HSTS, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP; inne `/wp-json/` → 404. WordPress widzi publiczny adres odwiedzającego (nie z sieci Dockera). Panel A2: `demo` / `lumi-demo` → `admin.php?page=lumi-panel`, z informacją o aplikacji na ekranie logowania. lumi-rezerwacje i lumi-sklep: 200.
- Lighthouse mobile na żywo: logowanie 89–100, start 100, punkty 100, statystyki 99; dostępność i dobre praktyki 100; SEO niskie celowo (`noindex`). Pierwszy pomiar logowania pokazał CLS 0,37 (ramka „Konta demo” pojawiała się nad formularzem po pobraniu konfiguracji); poprawione tego samego dnia (ekran pokazuje się w całości po konfiguracji), wdrożone przez `server/update.sh`, CLS 0.
- Nie sprawdzone automatem: powiadomienie testowe na prawdziwym Androidzie i iPhonie (po dodaniu do ekranu początkowego) oraz tryb offline na telefonie; do przejścia ręcznie.

