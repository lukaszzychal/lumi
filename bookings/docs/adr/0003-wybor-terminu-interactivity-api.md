# 0003. Wybór terminu na stronie: Interactivity API; Vue w panelu admina

- Status: accepted
- Data: 2026-11-04

## Kontekst
Wariant B „łuk światła” (wybór terminu w 3 grupach godzin) ma działać szybko na telefonie (Lighthouse ≥ 95, budżet JS ≤ ~100 KB). Plan zakładał kalendarz w Vue jako blok Gutenberga. Interactivity API to oficjalny mechanizm WordPressa do interaktywnych bloków: dyrektywy w HTML, renderowanie po stronie serwera, tylko frontend, bez dodatkowego frameworka (dokumentacja WordPress; porównania z Vue nie znaleziono, koszt Vue do pomiaru).

## Decyzja
- **Publiczny wybór terminu**: własny blok dynamiczny (render PHP) z **Interactivity API**; lista godzin renderowana po stronie serwera, JS tylko dla zmiany dnia i wyboru godziny; dostępny z klawiatury.
- **Panel admina** (wizyty na dziś, widok tygodnia): **Vue 3 + TypeScript** jako osobna strona w panelu WordPress.
- Dane przez REST API pluginu (uprawnienia i nonce).

## Konsekwencje
- Zyskujemy: minimalny JS na stronie publicznej, spójność z ekosystemem WordPress, Vue pozostaje widoczne w portfolio (panel), bez ryzyka dla Lighthouse.
- Tracimy: dwie technologie frontendowe w jednym pluginie; zespół musi znać Interactivity API (nowsze, mniej materiałów).
- Do zrobienia: pomiar rozmiaru JS bloku; test klawiaturą i czytnikiem; w razie problemów z API fallback do zwykłego JS.

## Rozważane alternatywy
1. Vue w bloku na stronie publicznej: zgodne z planem i stackiem autora, ale dochodzi runtime frameworka do budżetu JS.
2. Czysty JS bez Interactivity API: najlżejszy, ale własny „klej” stanu i brak konwencji WordPressa.
3. React (domyślny dla edytora blokowego): poza stackiem autora.

