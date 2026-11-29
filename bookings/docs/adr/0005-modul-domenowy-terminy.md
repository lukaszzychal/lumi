# 0005. Logika wolnych terminów jako czysty moduł PHP niezależny od WordPressa

- Status: accepted
- Data: 2026-11-04

## Kontekst
Kluczowa logika projektu (wolne terminy, kolizje, przerwy, grafik, urlopy, strefa Europe/Warsaw) musi być testowalna bez WordPressa i bez bazy, a przy tym obronialna na rozmowie. STACK-DECISION: logikę produktu piszemy jako czysty, testowany moduł niezależny od widoku i frameworka.

## Decyzja
Katalog `src/Domain` w pluginie: **czyste PHP 8.4** (bez funkcji `wp_*`), obiekty wartości (przedział czasu, slot, usługa, pracownik, grafik), `Clock` wstrzykiwany (testy czasu), interfejsy repozytoriów; WordPress to **adapter** implementujący interfejsy (CPT, własne tabele, REST). Testy PHPUnit przed UI: granice godzin, przerwy, urlopy, usługa dłuższa niż okno, zmiana czasu (marzec/październik), wyścig przy rezerwacji (na poziomie adaptera).

## Konsekwencje
- Zyskujemy: szybkie testy bez WordPressa, możliwość użycia modułu później w A5 (SaaS na Laravelu), czytelna granica odpowiedzialności.
- Tracimy: dodatkowa warstwa (adaptery), więcej plików na start.
- Do zrobienia: konfiguracja PHPUnit i Composera w pluginie, pierwszy test (red) przed implementacją.

## Rozważane alternatywy
1. Logika w klasach WordPressa i funkcjach: najszybciej na początek, ale trudna do testów i do obrony.
2. Pełna architektura heksagonalna z kontenerem DI: przerost formy dla pluginu tej skali.

## Realizacja
Moduł powstał przy wsparciu AI, na podstawie napisanych wcześniej testów.
