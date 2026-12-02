# 0003. Karty podarunkowe: własna księga operacji

- Status: accepted (2026-12-02, "Makiety i ADR OK")
- Data: 2026-11-30

## Kontekst
Karta ma saldo, bywa używana częściowo, a cena usługi jest tekstem „od 120 zł”, więc kwotę zna dopiero salon po wizycie. Dwie osoby mogą rozliczać tę samą kartę naraz.

## Decyzja
Czysty moduł PHP (`src/Domain/GiftCard`, kwoty w groszach jako liczby całkowite) i dwie tabele: karty oraz operacje (tylko dopisywanie).
- Operacje: wydanie, blokada (rezerwacja), zwolnienie (odwołanie), rozliczenie (wizyta), zwrot. Saldo dostępne = wydane + zwroty − rozliczone − aktywne blokady.
- Blokada przy rezerwacji do kwoty „od” i nie więcej niż dostępne saldo. Rozliczenie może być wyższe, jeśli pozwala saldo, i zwalnia blokadę.
- Współbieżność: transakcja z blokadą wiersza karty (`SELECT … FOR UPDATE`) i unikalny klucz operacji (karta, rodzaj, numer wizyty). Powtórzone żądanie nie odejmuje drugi raz.
- Kod: 80 bitów losowości, zapis jako HMAC-SHA256 z sekretem z `.env`, w panelu tylko 4 ostatnie znaki; limit prób na adres; jednakowa odpowiedź dla złego i nieistniejącego kodu.
- Wydanie po opłaceniu, idempotentne (unikalny klucz: pozycja zamówienia i numer sztuki). Nieudany mail: nowy kod unieważnia poprzedni, dopóki karta nie była użyta.
- Karta tylko na usługi.

## Konsekwencje
- Zyskujemy: pełną historię, testowalne reguły, odporność na wyścig i powtórzenia.
- Tracimy: więcej kodu niż gotowa wtyczka; kodu nie da się odczytać z bazy, można tylko wydać nowy.
- Skutek dla A2: potrzebna liczbowa cena minimalna usługi; wyznaczana z istniejącego tekstu, a gdy się nie da, bez blokady.

## Rozważane alternatywy
1. Kupony WooCommerce jako karty: gotowe, ale bez blokad i księgi, a rezerwacja nie jest zamówieniem.
2. Gotowa wtyczka kart: nie zna rezerwacji, dodatkowa zależność.
3. Jedno pole z saldem: proste, bez historii i z ryzykiem podwójnego odjęcia.
