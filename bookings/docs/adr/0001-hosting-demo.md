# 0001. Hosting dema WordPressa: na razie lokalnie (Docker)

- Status: accepted
- Data: 2026-11-04

## Kontekst
Cloudflare Pages hostuje tylko statyki, więc WordPress (PHP + baza) wymaga serwera. Autor jeszcze nie wybrał VPS. Propozycje i ceny: Portfolio360 `docs/HOSTING-VPS.md` (Mikrus 3.5 ok. 197 zł/rok, Hetzner od ok. 6 EUR/mies. netto, nazwa.pl). Dla Mikrusa 3.x nie potwierdzono, czy działa Docker.

## Decyzja
Budujemy i testujemy **lokalnie w Docker Compose** (WordPress + MariaDB + WP-CLI), bez zależności od hostingu. Decyzję o serwerze demo podejmuje autor **przed etapem 8 (wdrożenie)**. Kandydat: Mikrus 3.5 po potwierdzeniu u wsparcia, że działa Docker; plan B: Hetzner. Serwer demo ma być **osobny od strony `lukaszzychal.dev`**.

## Konsekwencje
- Zyskujemy: pełne tempo prac bez kosztu i bez ryzyka dla strony autora; środowisko odtwarzalne jedną komendą.
- Tracimy: do etapu 8 brak publicznego dema (`lumi-rezerwacje.lukaszzychal.dev` nie istnieje); hub i karta na stronie autora mają etap 2 jako „W planie”.
- Do zrobienia: przed etapem 8 wybór VPS, utwardzenie serwera (plan D5), kopie zapasowe, `noindex`; link do huba w stopce motywu.

## Aktualizacja 2026-11-28
Serwer demo jest wybrany i działa (Contabo VPS 6, alias `portfolio-demo`, Portfolio360 `docs/SERVER-DEMO.md`). Pliki wdrożenia: `docs/DEPLOY.md`.

## Rozważane alternatywy
1. Tylko lokalnie + nagranie wideo: 0 zł, ale to nie jest „live demo” wymagane przez standard projektów.
2. Mikrus 3.5: najtańszy, polski; ryzyka: LXC, 7 portów, Docker niepotwierdzony.
3. Hetzner: pełny root i własne IPv4, ok. 2–3 razy drożej.
4. WordPress Playground (WordPress w przeglądarce): nie zweryfikowano; brak trwałości, poczty i crona, więc nie nadaje się do rezerwacji.

