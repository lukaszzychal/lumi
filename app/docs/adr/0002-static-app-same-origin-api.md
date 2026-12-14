# 0002. Hosting: statyczna aplikacja i API pod tym samym adresem

- Status: accepted (2026-12-10, koordynator za zgodą autora)
- Data: 2026-12-10

## Kontekst
Aplikacja potrzebuje sesji w ciasteczku HttpOnly i nie powinna mieć osobnego serwera Node na współdzielonym serwerze demo (RAM, utrzymanie).

## Opcje
1. **`nuxt generate` (SPA z prerenderowaną powłoką), pliki serwuje Caddy pod `lumi-aplikacja.lukaszzychal.dev`, a `/wp-json/*` Caddy przekazuje do kontenera WordPressa A2.** API jest pod tym samym adresem: bez CORS, ciasteczko `SameSite=Lax`, `Secure`, `HttpOnly` działa bez wyjątków.
2. Nuxt SSR w kontenerze Node. Lepszy pierwszy render dla SEO, którego tu nie potrzebujemy (noindex, ekrany po zalogowaniu); kolejny proces na serwerze.
3. Aplikacja na Cloudflare Pages, API na `lumi-rezerwacje`. Wymaga CORS z poświadczeniami i ciasteczek `SameSite=None` między domenami, które przeglądarki coraz częściej blokują.

## Decyzja
Opcja 1. Lokalnie to samo: `nuxt dev` na porcie 3004 przekazuje `/wp-json` do WordPressa na 8082, a `make preview` (port 3005) podaje build z tymi samymi nagłówkami co serwer. Na serwerze pliki serwuje mały kontener Caddy w sieci `proxy` (publiczny Caddy nie ma montowania plików, a jego zmiana dotyczyłaby wszystkich dem); przepuszcza do WordPressa tylko `/wp-json/lumi-client/*`, reszta `/wp-json/` daje 404 (API A2 zostaje pod adresem A2, plik `.ics` też). CSP ustawia ten kontener: `script-src 'self'` z hashami kilku skryptów inline, które drukuje Nuxt (liczone po buildzie przez `scripts/postbuild.mjs`), bez `unsafe-inline`.

Service worker piszemy sami (`scripts/sw-template.js`, lista plików do cache generowana po buildzie), zamiast modułu `@vite-pwa/nuxt`: jego wersja 2 zmieniła API opcji, a własny plik ma ok. 80 linii, nie cache'uje API (dane osobowe nie zostają w urządzeniu) i obsługuje push w tym samym pliku.

## Konsekwencje
- Zyskujemy: zero dodatkowych procesów, pliki statyczne z cache, sesja tylko w HttpOnly.
- Tracimy: pierwszy render ekranów z danymi jest po stronie przeglądarki (powłoka jest prerenderowana, dane dochodzą z API); WordPress A2 dostaje ruch z dwóch hostów, więc wtyczka zna oba adresy tylko przez konfigurację (`LUMI_APP_URL`).
