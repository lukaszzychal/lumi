# lumi-booking (plugin rezerwacji, demo Studio Lumi)

Fikcyjny salon, dane przykładowe. Zasady architektury: `docs/adr/0002`, `0003`, `0005`.

## Moduł domenowy `src/Domain` (czyste PHP 8.4, bez WordPressa)
| Plik | Kto napisał | Rola |
|---|---|---|
| `AvailabilityCalculator::freeStarts` | **autor** (szkielet z regułami 1-6 w opisie klasy) | wolne godziny rozpoczęcia w dniu |
| `BookingService::book` | **autor** (kroki 1-5 w opisie klasy) | zajęcie terminu bez podwójnych rezerwacji |
| `TimeRange`, `Service`, `Staff`, `SlotGrid`, `WorkingSchedule`, `Booking`, `BookingRequest`, wyjątki | agent (pomocnicze, można przepisać) | obiekty wartości, siatka 30 min, grafik z DST |
| `SlotRepository`, `Clock` | agent | porty (adapter WordPress dojdzie w kolejnym plasterku) |

## Testy
```bash
composer install
composer test                                   # wszystkie
./vendor/bin/phpunit --filter AvailabilityCalculatorTest
./vendor/bin/phpunit --filter BookingServiceTest
```

Czas liczymy w UTC; lokalna strefa (Europe/Warsaw) tylko w `WorkingSchedule`. Sloty co 30 minut; do okna pracy muszą się zmieścić zajęte sloty (usługa + przerwa zaokrąglone w górę). Wyścig przy zapisie rozstrzyga atomowe `SlotRepository::claim()` (kolizja = `SlotTaken`).

## Adapter WordPressa `src/Wp` (plasterek 2b, agent)
| Plik | Rola |
|---|---|
| `Schema` | tabele `wp_lumi_bookings` i `wp_lumi_slots` (klucz główny `staff_id + slot_start`), `dbDelta` |
| `WpdbSlotRepository` | `SlotRepository` na MariaDB: transakcja, duplikat klucza lub zakleszczenie = `SlotTaken` |
| `PostTypes`, `Catalog`, `HoursParser`, `Seeder`, `Cli` | typy wpisów „Usługa” i „Pracownik” z polami w panelu, godziny i urlopy, `wp lumi seed` |
| `BookingInput`, `InvalidInput`, `BookingStore`, `Mailer`, `SystemClock` | walidacja, zapis rezerwacji, mail potwierdzający, zegar |
| `Rest` | `GET /lumi/v1/services`, `/services/{id}/staff`, `/availability`, `POST /bookings`, `GET /bookings/{token}`, `POST /bookings/{token}/cancel` |

Bezpieczeństwo REST: nonce `wp_rest` przy zapisie, honeypot (`website`), limit 10 prób na godzinę z adresu, walidacja po stronie serwera, odwołanie przez 32-znakowy token do 12 godzin przed wizytą. Endpointy zależne od rdzenia zwracają `501 lumi_core_not_ready`, dopóki autor go nie zaimplementuje.

Testy adaptera: `./vendor/bin/phpunit` (parser godzin, walidacja), `make race` (8 równoległych prób zajęcia tych samych slotów w prawdziwej bazie), `make e2e` (REST od początku do końca; wymaga gotowego rdzenia).
