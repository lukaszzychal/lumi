# 0001. Nuxt PWA i wtyczka `lumi-client` w WordPressie A2

- Status: accepted (2026-12-10, koordynator za zgodą autora)
- Data: 2026-12-10

## Kontekst
A4 to aplikacja klientki salonu: konto, historia wizyt, punkty, powiadomienia i statystyki dla właścicielki. Plan mówi „Nuxt 3 (Vue 3 + TS) PWA na REST WP”. Historia wizyt to rezerwacje A2 (`wp_lumi_bookings`), więc dane są w bazie A2. Nuxt 3 kończy wsparcie, aktualna stabilna linia to Nuxt 4.

## Opcje
1. **Nuxt 4 (statyczny build) + nowa wtyczka `app/plugins/lumi-client` instalowana w WordPressie A2.** Wtyczka czyta rezerwacje A2, dodaje swoje tabele (konta, kody, sesje, punkty, subskrypcje push) i REST `lumi-client/v1`. Czysta domena w `src/Domain`, adaptery w `src/Wp`, jak w `lumi-booking`.
2. Osobna instalacja WordPressa dla A4 (jak A3). Czyste odcięcie, ale historia wizyt byłaby pusta albo kopiowana między bazami.
3. Osobny backend (np. Node/Laravel) czytający bazę A2. Inny stos do utrzymania i drugi model uprawnień; plan mówi o REST WP.

## Decyzja
Opcja 1. Nuxt 4.x z TypeScriptem w trybie ścisłym (Nuxt 4 jest wspieraną linią następującą po Nuxt 3; API Vue i plików jest to samo). Wtyczka PHP 8.4, przestrzeń nazw `Lumi\Client`, PHPUnit. Kod A2 zmieniamy tylko małymi, ogólnymi zaczepami:
- akcja `lumi_booking_reminded` po wysłanym przypomnieniu (A4 dokłada powiadomienie push).

Wstępny wybór usługi i osoby w kreatorze A2 (ADR 0006) wycofaliśmy razem z linkiem: rezerwacja jest w aplikacji (ADR 0007).

## Konsekwencje
- Zyskujemy: prawdziwa historia z A2, jedna baza i jeden reset, ta sama konwencja kodu co A2/A3.
- Tracimy: wtyczka A4 zależy od schematu A2 (czyta `wp_lumi_bookings`); zmiana schematu A2 wymaga sprawdzenia A4. Lokalny stos A4 to stos A2 z dodatkowym montowaniem wtyczki (`app/docker-compose.a2.yml`), bez zmian w `bookings/docker-compose.yml`.
