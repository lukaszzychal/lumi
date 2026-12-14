# 0004. Punkty lojalnościowe: księga operacji

- Status: accepted (2026-12-10, koordynator za zgodą autora)
- Data: 2026-12-10

## Kontekst
Klientka dostaje punkty za odbyte wizyty i wymienia je na nagrody. Ceny usług w A2 to tekst („od 120 zł”); kwoty faktycznie zapłaconej system nie zna.

## Opcje
1. **Księga operacji tylko do dopisywania (naliczenie, wymiana, wygaśnięcie), saldo liczone z księgi.**
2. Jedna kolumna z saldem. Prosta, bez historii i z ryzykiem podwójnego naliczenia.
3. Gotowa wtyczka lojalnościowa WooCommerce. A2 nie ma WooCommerce; punkty za wizyty, nie zakupy.

## Decyzja
Opcja 1, czysta domena `Lumi\Client\Domain\Loyalty` z testami (TDD).
- **Naliczenie:** 1 pkt za 1 zł ceny usługi (liczba z tekstu ceny, „od 120 zł” → 120; bez liczby: 0 pkt). Tylko wizyta odbyta: status `confirmed` i koniec wizyty przed „teraz”. Odwołana nie daje punktów. Jedno naliczenie na rezerwację (unikalny klucz `booking_id` dla naliczeń), więc powtórne przetwarzanie nic nie dodaje.
- **Data naliczenia** = koniec wizyty (UTC), nie chwila przetworzenia, żeby wygaśnięcie liczyło się od wizyty.
- **Wygaśnięcie:** punkty z naliczenia wygasają po 12 miesiącach kalendarzowych od końca wizyty, liczonych w strefie Europe/Warsaw (zmiana czasu nie przesuwa granicy o godzinę). W chwili równej granicy punkty już są wygasłe.
- **Wymiana zużywa najstarsze punkty najpierw (FIFO)**, więc wygasa tylko niewykorzystana reszta naliczenia.
- **Saldo nigdy ujemne:** wymiana droższa niż saldo jest odrzucona.
- **Katalog nagród** (stały, w kodzie): 300 pkt „Kawa i ekspresowe modelowanie”, 600 pkt „Kuracja odbudowująca gratis do strzyżenia”, 1000 pkt „50 zł rabatu na koloryzację”. Wymiana daje kod do pokazania w salonie (bez integracji z kasą).
- **Współbieżność:** wymiana w transakcji z blokadą wiersza konta (`SELECT … FOR UPDATE`), saldo liczone wewnątrz transakcji; dwie równoległe wymiany nie zejdą poniżej zera.
- **Kiedy naliczamy:** przy każdym odczycie salda i historii (synchronizacja odbytych wizyt danego adresu) oraz w godzinnym zadaniu; idempotencja z unikalnego klucza.

## Konsekwencje
- Zyskujemy: historia punktów, testowalne reguły, odporność na wyścig i powtórzenia.
- Tracimy: punkty liczone z ceny katalogowej „od”, nie z faktycznej kwoty; zmiana ceny w katalogu zmienia punkty tylko dla wizyt jeszcze nienaliczonych. Wygaśnięcie liczone przy odczycie (nie osobne operacje „wygaśnięcie” w bazie), co wystarcza, bo saldo i tak wylicza się z księgi.
