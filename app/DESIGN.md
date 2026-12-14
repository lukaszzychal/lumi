# DESIGN: Studio Lumi: Klientka (A4)

Nowych wariantów nie generujemy. Aplikacja stosuje system designu A1/A2 bez zmian (`../site/DESIGN.md`, `../bookings/DESIGN.md`, tokeny z `../bookings/theme/lumi/theme.json`). Ten plik opisuje tylko, jak go stosujemy na ekranach aplikacji.

## Tokeny (z A2, bez zmian)
- Kolory: surface `#FFF8F6`, low `#FFF1EB`, mid `#FFEAE1`, high `#FFE2D6`, tekst `#271811`, tekst drugorzędny `#54433C`, obrys `#87736B`, linia `#DAC1B8`, terakota `#9E4F2A` (przyciski, aktywna zakładka), `#803815` tylko dla tekstu akcentowego, ciemny brąz `#3E2D24` (baner demo), tekst na ciemnym `#FFEDE6`.
- Fonty lokalne, te same 4 pliki co A2: EB Garamond 400 (nagłówki, saldo punktów, liczby w statystykach) i DM Sans (reszta). Skala: h1 30/36, h-sm 22/30, body 15/24, etykiety 12/16 wersalikami z odstępem.
- Zaokrąglenia 4 px (przyciski, pola, zakładki), 8 px (karty). Bez „pill”.
- Ruch: krzywa `cubic-bezier(0.22, 0.7, 0.2, 1)`, 300 ms tylko na zmianę tła i koloru; bez animacji układu; `prefers-reduced-motion` wyłącza przejścia.
- Jeden „odważny” element (jak łuk światła w A2): **saldo punktów jako duża liczba w serifie z łukiem** (ten sam półokrąg z kropką co w A2, kropka przesuwa się wraz z postępem do najbliższej nagrody, `aria-hidden`; treść niesie tekst „Do nagrody brakuje N pkt”).

## Układ aplikacji
- **390 px najpierw.** Jedna kolumna, odstęp boczny 16 px, maks. szerokość treści 640 px (na desktopie wyśrodkowana kolumna, statystyki do 960 px).
- **Dolny pasek zakładek** (zasięg kciuka): Start, Wizyty, Punkty, Konto; u właścicielki dodatkowo Statystyki. Każda zakładka ≥ 48 px wysokości, ikona + podpis tekstowy (ikony proste SVG, nie emoji), aktywna: terakota + podkreślenie 2 px + `aria-current="page"`. Pasek uwzględnia `env(safe-area-inset-bottom)`.
- Na ekranach ≥ 900 px pasek zostaje na dole (spójność z telefonem, aplikacja jest mobilna z natury).
- **Baner demo** u góry, jak w A2 (ciemny brąz, jedno zdanie: dane fikcyjne, reset o 3:00).
- Cele dotykowe ≥ 44 px, główne działanie ekranu w dolnej połowie (np. „Wymień” na karcie nagrody, „Wyślij kod”).

## Ekrany
- **Logowanie:** nagłówek, pole e-mail, „Wyślij kod”; potem pole na 6 cyfr (`inputmode="numeric"`, `autocomplete="one-time-code"`). Pod spodem sekcja demo z dwoma przyciskami i podglądem wysłanego maila.
- **Start:** karta „Najbliższa wizyta” (usługa, osoba, data słownie, godzina; „Dodaj do kalendarza”, „Odwołaj”), karta punktów z łukiem, przyciski „Umów ponownie” (ostatnia usługa u tej samej osoby) i „Umów nową wizytę”.
- **Umów wizytę** (`/umow`, z Startu i Wizyt; bez nowej zakładki, bo przy 5–6 zakładkach na 320 px etykiety by się nie zmieściły): kroki „usługa → osoba → termin → dane”, nad krokiem „Krok N z 4”. Wybór terminu jak w A2 (`bookings/DESIGN.md`, „wybór terminu”): jednowierszowe podsumowanie, pasek 7 dni (krótka nazwa dnia, duży numer w serifie, „N wolnych” albo „brak wolnych”, dzień bez terminów z przerywanym obrysem i podpisem), grupy Rano / Południe / Wieczór z liczbą wolnych, tylko wolne godziny w siatce 3 kolumn (5 na desktopie), wybrana godzina i dzień: terakota z `aria-pressed`. Pasek z wybranym terminem i „Dalej” przyklejony nad dolnymi zakładkami, w zasięgu kciuka. Dane: imię i telefon z ostatniej rezerwacji, e-mail z konta (bez edycji), zgoda. Po kolizji terminu powrót do godzin z komunikatem, dane zostają. Ekran końcowy z linkami do kalendarza.
- **Wizyty:** lista chronologiczna (nadchodzące, potem odbyte), stan tekstem („odbyta”, „odwołana”, „zaplanowana”), punkty za wizytę.
- **Punkty:** saldo, najbliższe wygaśnięcie, nagrody (karta z kosztem i przyciskiem „Wymień”, zablokowany z opisem, gdy brakuje punktów), historia operacji, wymienione kody.
- **Powiadomienia** (z Konta): przełączniki, „Wyślij powiadomienie testowe”, opis przy braku obsługi i informacja dla iPhone'a.
- **Konto:** e-mail, eksport danych, usunięcie konta (potwierdzenie w oknie dialogowym), wylogowanie.
- **Statystyki:** wybór zakresu (8 lub 12 tygodni), kafle liczb w serifie, wykres słupkowy wizyt na tydzień i godzin szczytu (SVG z `role="img"` i opisem) oraz pod każdym wykresem tabela z tymi samymi danymi (rozwijana `details`).

## Stany
- Ładowanie: szkielet o stałej wysokości (bez skoków układu), tekst dla czytnika w `role="status"`.
- Offline: powłoka działa (service worker), ekrany z danymi pokazują „Brak połączenia. Dane pokażą się, gdy wrócisz do sieci.” z przyciskiem „Spróbuj ponownie”. Danych z API nie trzymamy w urządzeniu (prywatność), więc offline nie ma starych danych.
- Nowa wersja: pasek nad zakładkami „Jest nowa wersja aplikacji” + „Odśwież”.
- Błąd: komunikat po polsku, bez szczegółów technicznych.

## Zakazy (z A2, obowiązują)
Bez gradientów fiolet–niebieski i glassmorphism, bez wyśrodkowanego hero z dwoma przyciskami, bez „3 kart z ikoną”, bez emoji, zaokrąglenia tylko z tokenów, bez sztucznych liczb i opinii, bez słów: bezproblemowy, rewolucyjny, odblokuj, przenieś na wyższy poziom, innowacyjny, kompleksowy. Bez konfetti przy wymianie punktów.

## Dostępność
WCAG 2.2 AA: kontrast ≥ 4,5:1, widoczny fokus (obrys 2 px terakota, odstęp 3 px), klawiatura, etykiety pól, komunikaty w `role="status"`/`role="alert"`, przejście do treści, tytuł strony zmienia się z ekranem, fokus na nagłówku po zmianie ekranu, wykresy z tabelą.
