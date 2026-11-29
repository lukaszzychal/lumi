# Makiety pozostałych ekranów Rezerwacji (etap 4, 2026-11-04)

Kierunek: wariant B z `docs/variants/` (łuk światła), tokeny z A1 (`../variants/shared.css`, `screens.css`). Statyczne HTML, dane fikcyjne; zrzuty `*-mobile.png` (okno 500 px) i `*-desktop.png` (1280 px). Oglądać przez serwer HTTP z katalogu głównego repozytorium (fonty ładują się względną ścieżką).

## Ścieżka klientki
| Ekran | Plik | Uwagi |
|---|---|---|
| Krok 1: usługa | `01-usluga` | 8 usług z A1 w 3 grupach (Fryzjerstwo, Kolor, Beauty corner), wybór przez przyciski radio w całych wierszach (≥ 56 px) |
| Krok 2: osoba | `02-osoba` | „Dowolna osoba” + osoby wykonujące usługę, z najbliższym wolnym terminem |
| Krok 3: termin | `../variants/b-luk-swiatla` | wybrany wariant B |
| Krok 4: dane | `04-dane`, `04b-dane-bledy` | imię, telefon, e-mail, uwagi, zgoda RODO, honeypot; komunikaty błędów przy polu i w tekście (`role="alert"`) |
| Termin zajęty (kolizja) | `05b-kolizja` | po przegranym wyścigu: dane zostają, 6 najbliższych wolnych terminów; nic nie zostało zapisane |
| Krok 5: potwierdzenie | `05-potwierdzenie` | numer wizyty, plik .ics, link do odwołania, zasady odwołania |
| Odwołanie z linku | `06-odwolanie` | bez logowania, token w linku |
| Mail potwierdzający | `07-mail` | HTML + wersja tekstowa (te same dane i linki) |

## Panel właścicielki (3 warianty do wyboru)
| Wariant | Plik | Co pokazuje | Ocena (zrzuty 500 i 1280 px) |
|---|---|---|---|
| A: lista | `p-a-lista` | wizyty dnia w kolejności godzin | najczytelniejszy na telefonie, najlepszy dla czytnika ekranu; nie pokazuje „dziur” w grafiku |
| B: wg osób | `p-b-osoby` | kolumny Jakub/Marta/Ola, bloki wg godzin | pokazuje równoległą pracę i wolne okna; działa też na telefonie (3 wąskie kolumny), ale blok nie jest listą dla czytnika ekranu |
| C: tydzień | `p-c-tydzien` | tabela osoby × dni z liczbą wizyt i obłożeniem; urlop kreskowaniem i słowem | przegląd tygodnia; zgodny z wymaganiem „widok tygodnia” |

**Rekomendacja:** panel ma dwa widoki z planu: „na dziś” = **A** (domyślny, dostępny), „tydzień” = **C**. Wariant B (kolumny osób) jako opcjonalny przełącznik widoku dnia na komputerze, później.

## Zespół (fikcyjny)
Jakub (fotel 02): strzyżenia, kuracje, upięcia. Marta (fotel 01): kolor, balayage, stylizacje. Ola (beauty corner): brwi i rzęsy, manicure.

## Znalezione i naprawione przy przeglądzie
- Klasa `.next` zbiegła się z kartą z wariantu C (nieczytelne podpisy): zmieniona na `.nx`.
- Link polityki prywatności był niebieski (poza paletą): kolor akcentowy.
- Daty tygodnia w panelu C były przesunięte o jeden dzień: poprawione (4 listopada 2026 to środa).
- Nie sprawdzono: prawdziwego 390 px (emulator), czytnika ekranu, kontrastu automatem (do audytu, etap 7).
