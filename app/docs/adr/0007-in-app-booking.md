# 0007. Rezerwacja w aplikacji na silniku A2

- Status: accepted (2026-12-11, koordynator za zgodą autora po teście aplikacji). Zastępuje [0006](0006-rebooking-deep-link.md).
- Data: 2026-12-11

## Kontekst
Autor sprawdził aplikację: działa, ale nowej wizyty nie da się umówić od zera, a „Umów ponownie” wyprowadza na stronę A2, gdzie trzeba wpisać dane jeszcze raz. Koordynator zdecydował: rezerwacja ma być w aplikacji.

## Opcje
1. **Trasy w `lumi-client` z sesją aplikacji; dostępność liczona klasami A2, zapis przez wewnętrzne wywołanie `POST /lumi/v1/bookings`.** Aplikacja nie zna nonce WordPressa; wtyczka wywołuje trasę A2 wewnątrz WordPressa (`rest_do_request` ze świeżym nonce, jak przy odwołaniu wizyty).
2. Otworzyć `lumi/v1` przez Caddy aplikacji i rezerwować wprost. Wymaga nonce (strona aplikacji jest statyczna, nie ma skąd go wziąć) i nie wiąże rezerwacji z kontem: każdy mógłby podać cudzy e-mail.
3. Własna kopia logiki rezerwacji w `lumi-client`. Dwa miejsca z regułami siatki, wyprzedzenia, kolizji i maili; łatwo o rozjazd.

## Decyzja
Opcja 1.
- `GET /booking/services` (usługi i dane do formularza z ostatniej rezerwacji), `GET /booking/services/{id}/staff`, `GET /booking/week?service=&staff=<id>|any&week=0..7`, `POST /booking`. Wszystkie wymagają sesji; `POST` także nagłówka `X-Lumi-Client`.
- Tydzień: 7 dni od dziś (bez przeszłych dni), horyzont 8 tygodni jak w kreatorze A2. Godziny liczy `AvailabilityCalculator` A2 z tym samym wyprzedzeniem (60 min). „Dowolna osoba” łączy wolne godziny wszystkich osób wykonujących usługę; przy godzinie są osoby wolne w tym momencie, aplikacja rezerwuje pierwszą (jak A2). Czysta logika w `Domain/Booking` (`BookingWeek`, `FreeSlots`) z testami.
- Zapis przechodzi przez trasę A2, więc walidacja (`BookingInput`), blokada slotów (unikalne sloty w bazie rozstrzygają wyścig), pola dodatkowe innych wtyczek, limit A2 na adres IP i mail z potwierdzeniem działają bez zmian. E-mail zawsze pochodzi z sesji: pole `email` z żądania jest pomijane. Dodatkowy limit: 10 prób na godzinę na konto.
- „Umów ponownie” otwiera ten sam ekran z `?usluga=&osoba=`, od kroku „termin”. Ustawienie `LUMI_BOOKING_URL` i wstępny wybór w kreatorze A2 usunięte (w A2 zostaje tylko akcja `lumi_booking_reminded`).

## Konsekwencje
- Zyskujemy: pełna rezerwacja w aplikacji, dane wypełnione z konta, jedna implementacja reguł (A2), wyścig o termin rozstrzyga ta sama baza.
- Tracimy: wtyczka A4 zależy od klas i trasy A2 (`Catalog`, `AvailabilityCalculator`, `WpdbSlotRepository`, `POST /lumi/v1/bookings`); zmiana ich kształtu w A2 wymaga sprawdzenia A4 (testy integracyjne A4 to wychwycą). Karta podarunkowa A3 w aplikacji nie jest pokazana (pole dodatkowe tylko w kreatorze A2).
