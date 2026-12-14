# 0009. Hosting na wspólnym serwerze demo: jeden obraz, sześć kontenerów, Caddy z przodu

- Status: accepted (2026-12-10), wdrożenie czeka na zgodę autora
- Decyzja: koordynator za zgodą autora

## Kontekst
Serwer demo (12 GB RAM, 6 vCPU) obsługuje już kilka WordPressów i inne dema. Jedynym publicznym wejściem jest Caddy (sieć Dockera `proxy`, certyfikaty Let's Encrypt). A5 potrzebuje PHP, kolejki, harmonogramu, PostgreSQL, Redis i skrzynki maili.

## Rozważane opcje
1. **Docker Compose na serwerze demo, obraz `serversideup/php:8.4-fpm-nginx` (wybrana).** Nudny, dobrze utrzymany obraz (nginx + php-fpm, użytkownik bez roota). Jeden obraz produkcyjny dla aplikacji, kolejki i harmonogramu (różne polecenia). Spójne z innymi demami.
2. **Laravel Octane / FrankenPHP.** Szybsze, ale stan w pamięci między żądaniami (np. `TenantContext`) wymaga osobnego przeglądu; zysk niepotrzebny przy ruchu demo.
3. **Zarządzany hosting (Forge, Vapor, Cloud).** Wygodne, ale płatne i poza wspólnym serwerem.

## Decyzja
Opcja 1. `docker-compose.server.yml` (samodzielny plik, nie nakładka na lokalny, bo lokalny montuje źródła i wystawia porty):

| Kontener | Rola | Limit pamięci |
|---|---|---|
| `app` | nginx + php-fpm, w sieci `proxy` (Caddy → `lumi-cloud-app-1:8080`) | 384 MB |
| `queue` | `queue:work` (Redis): przypomnienia, eksporty, maile | 192 MB |
| `scheduler` | `schedule:work` | 128 MB |
| `postgres` | PostgreSQL 17 | 384 MB |
| `redis` | kolejka, cache, sesje; bez zapisu na dysk, z hasłem | 96 MB |
| `mailpit` | skrzynka testowa, UI tylko na `127.0.0.1:8028` | 64 MB |

Zmierzone w próbie lokalnej (obraz produkcyjny, dane demo): łącznie ok. 250 MB w spoczynku, limity sumują się do ok. 1,25 GB.

Bezpieczeństwo: `APP_DEBUG=false`, logi na stderr, sekrety tylko w `.env` serwera (prawa 600, generowane przez `server/make-env.sh`), Redis z hasłem, żadnych portów poza Mailpit na localhost. Nagłówki: CSP, ramki, referrer, robots ustawia aplikacja (`SecurityHeaders`), HSTS nginx w obrazie, Caddy podmienia `X-Robots-Tag` także dla plików statycznych. Domyślne nagłówki obrazu, które dublowały i przeczyły nagłówkom aplikacji (`X-Frame-Options: SAMEORIGIN` obok `DENY`), są wyłączone.

Wycofanie bez przebudowy: `server/update.sh` zachowuje poprzedni obraz jako `lumi-cloud-app:previous`.

## Konsekwencje
- Zyskujemy: przewidywalne zużycie pamięci, jeden obraz, próba generalna możliwa lokalnie.
- Tracimy: budowa obrazu na serwerze zajmuje ok. 1–2 min i chwilowo więcej pamięci (npm build).
- Pojedyncze punkty awarii: jeden serwer i jedna baza bez repliki; świadomie, bo dane demo odtwarza reset.
