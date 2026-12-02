# 0001. Osobna instalacja, wspólny kod rezerwacji

- Status: accepted (2026-12-02, "Makiety i ADR OK")
- Data: 2026-11-30

## Kontekst
Sklep ma działać w jednym serwisie z rezerwacjami (karta podarunkowa, polecenia po wizycie), a demo A2 ma zostać bez zmian jako poprzedni etap.

## Decyzja
Nowa instalacja WordPressa (`shop/docker-compose.yml`, adres `lumi-sklep.lukaszzychal.dev`). Wtyczka `lumi-booking` i motyw `lumi` są montowane z `../bookings` (jedno źródło). Sklep to wtyczka `lumi-shop` i motyw potomny `lumi-shop`. WooCommerce i wtyczka Stripe w przypiętych wersjach. `lumi-booking` dostaje ogólne punkty zaczepienia (walidacja przed zapisem, utworzenie, odwołanie, dodatkowe pole, dane wizyty w panelu i w mailu) i nie wie o istnieniu sklepu.

## Konsekwencje
- Zyskujemy: demo A2 bez sklepu, brak kopii kodu, czytelny przyrost etapu.
- Tracimy: drugi WordPress z bazą na serwerze; zmiana w `lumi-booking` dotyczy obu etapów.
- Do zrobienia: testy A2 (`make test e2e race a11y`) po każdej zmianie w `lumi-booking`; pomiar pamięci przed wdrożeniem.

## Rozważane alternatywy
1. WooCommerce doinstalowany do A2: taniej, ale zmienia skończone demo.
2. Kopia wtyczki rezerwacji w sklepie: dwie wersje tej samej logiki.
3. Sklep bez rezerwacji: karty nie da się użyć.
