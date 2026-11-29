# Lighthouse mobile, 2026-11-09 (lokalnie, localhost:8080)

Narzędzie: lighthouse@12, `--form-factor=mobile`, Chrome headless, środowisko Docker (bez CDN i kompresji produkcyjnej). Pełne raporty JSON: `docs/audit/lighthouse/`. Wynik na wdrożeniu będzie inny i trzeba go zmierzyć osobno.

| Strona | Wydajność | Dostępność | Praktyki | SEO | CLS | LCP | TBT |
|---|---|---|---|---|---|---|---|
| /rezerwacja/ | 99 | 100 | 100 | 66 | 0.006 | 1.8 s | 0 ms |
| /odwolanie/ (bez tokenu) | 98 | - | - | - | 0.001 | 2.0 s | 0 ms |
| /odwolanie/?token=… (prawdziwy token) | 98 | 100 | 100 | - | 0.04 | 2.0 s | 0 ms |

SEO 66 to wyłącznie zamierzony `noindex` (audyt `is-crawlable`); meta description jest dodana. Pomiar bez tokenu nie obejmuje danych wizyty; z tokenem widać realny układ strony odwołania.

## Historia poprawek tego dnia
| Krok | /rezerwacja/ | Zmiana |
|---|---|---|
| Wynik początkowy | perf 76, CLS 0,656 | serwer renderuje krok 1 jako ukryty, lista usług powstaje po hydracji, stopka skakała o ok. 500 px |
| Rezerwacja wysokości bloku do czasu `is-ready` | perf 99, CLS 0,001 | `.lumi-booking:not(.is-ready) { min-height: 62rem }` |
| Nagłówki bezpieczeństwa + CSP | best-practices 93 | CSP zablokowało worker `blob:` ze skryptu emoji WordPressa |
| Wyłączenie skryptu emoji | best-practices 100 | `Hardening::register()` |
| Strona odwołania: min-height tylko do czasu `is-ready` | CLS 0,224 | błąd: zdejmowanie rezerwacji kurczyło blok |
| Strona odwołania: stała `min-height: 19rem` | CLS 0,04 (z tokenem), 0,001 (bez) | `.lumi-cancel { min-height: 19rem }` |
