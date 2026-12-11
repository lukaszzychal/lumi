# 0003. Brak podwójnych rezerwacji pilnuje baza (ograniczenie wykluczające)

- Status: accepted (2026-12-10)
- Decyzja: koordynator za zgodą autora

## Kontekst
Recepcja, kierowniczka i (później) klientki online mogą w tej samej sekundzie zapisać różne osoby do tej samej stylistki. Sprawdzenie „czy wolne” w PHP, a potem zapis, przepuszcza wyścig.

## Rozważane opcje
1. **Ograniczenie wykluczające w PostgreSQL (wybrana):** `EXCLUDE USING gist (stylist_id WITH =, tstzrange(starts_at, ends_at, '[)') WITH &&) WHERE (status <> 'cancelled')` z rozszerzeniem `btree_gist`. Baza odrzuca nakładające się wizyty niezależnie od liczby procesów. Odwołane wizyty zwalniają termin. Przedział półotwarty pozwala na wizyty „na styk” (10:00–11:00 i 11:00–12:00).
2. **Blokada w aplikacji (`SELECT … FOR UPDATE` na stylistce lub blokada doradcza).** Działa, ale każda ścieżka zapisu musi pamiętać o blokadzie; import albo poprawka ręczna w bazie ją ominie.
3. **Siatka slotów (wiersz na każde 15 minut, unikalny indeks).** Prosta w MySQL, ale mnoży wiersze, komplikuje przesuwanie i zmianę długości usługi.

## Decyzja
Opcja 1. `AppointmentBook` zapisuje wizytę w transakcji (savepoint) i zamienia błąd `23P01` na wyjątek domenowy `SlotTaken` z polskim komunikatem. Reguły biznesowe, których baza nie zna (siatka 15 min, godziny otwarcia salonu, brak rezerwacji w przeszłości, stylistka z tego salonu), sprawdza czysta klasa `BookingRules` przed zapisem.

Test `tests/Concurrency/ParallelWritesTest` uruchamia 8 osobnych procesów PHP, które w tej samej chwili rezerwują ten sam termin: dokładnie jedna rezerwacja wygrywa, 7 dostaje „termin zajęty”. Test wykrył, że dwa wstawienia czekające na swoje sprawdzenie wykluczenia mogą się zakleszczyć (`40P01`); transakcja jest wtedy ponawiana (do 3 razy), a ponowienie trafia już na `23P01`.

## Konsekwencje
- Zyskujemy: gwarancję w jednym miejscu, także dla przyszłych ścieżek zapisu (rezerwacja online, import).
- Tracimy: przenośność (tylko PostgreSQL); testy też muszą działać na PostgreSQL, nie na SQLite.
- Strefa czasowa: sesja bazy ma `timezone = Europe/Warsaw`, bo Laravel zapisuje znaczniki bez przesunięcia.
