# DESIGN: Studio Lumi: Rezerwacje (A2)

Etap 2 (system designu) gotowy 2026-11-04. Bramka 1 (kierunek): **wariant B „łuk światła”** wybrany przez autora (2026-11-04). Podstawa: design z A1 (wariant 3 ze Stitcha); nowego designu nie generujemy.

## Kierunek
- Metafora (decyzja): „Kalendarz jak światło w oknie salonu: dzień ma swoją oś, a wolne terminy to plamy światła.”
- Źródła: design A1 (`../wizytowka-v2/DESIGN.md`, `src/styles/global.css`), referencje ekranów rezerwacji: `docs/references/booking-references.md`, warianty: `docs/variants/` (wybrany: `b-luk-swiatla.html`).
- Jeden „odważny” element: **łuk słońca** przy nagłówkach części dnia (Rano, Południe, Wieczór) i duże numery dni w serifie; reszta ekranu spokojna.

## Tokeny (z A1, bez zmian)
- Kolory: surface `#FFF8F6`, low `#FFF1EB`, mid `#FFEAE1`, high `#FFE2D6`, highest `#FADDD0`, tekst `#271811`, tekst drugorzędny `#54433C`, obrys `#87736B`, linia `#DAC1B8`, akcent terakota `#9E4F2A` (przyciski, wybrany termin), ciemny brąz `#3E2D24` (baner demo, pasek dolny). Dodatkowy `#803815` tylko dla tekstu akcentowego (kontrast).
- Typografia: **EB Garamond 400** (nagłówki, numery dni) + **DM Sans** (tekst, godziny), fonty lokalne (Fontsource, preload tych samych 4 plików co A1). Skala: display 44/50 desktop, h1 30/36 mobile, h-sm 22/30, body 15/24, label 11–12/16 wersaliki z odstępem.
- Zaokrąglenia 4 px (przyciski, godziny, dni), 8 px (karty), bez „pill”.
- Ruch: jedna krzywa `cubic-bezier(0.22, 0.7, 0.2, 1)`, 300 ms na zmianę tła przycisku godziny; **bez animacji układu**; `prefers-reduced-motion`: wyłączone przejścia. Brak smooth-scrolla i efektów scroll (ekran funkcjonalny).

## Komponent: wybór terminu (wariant B)
- **Układ mobile (390 px najpierw):** nagłówek i pasek postępu „Krok 3 z 5”, **jednowierszowe podsumowanie** (usługa · czas · cena · osoba), pasek tygodnia (7 dni), 3 grupy godzin (Rano 9–12, Południe 12–16, Wieczór 16–19) w siatce 3 kolumn, stały dolny pasek z wybranym terminem i przyciskiem „Dalej” (≥ 44 px, zasięg kciuka). Wszystkie wolne godziny dnia mieszczą się w jednym ekranie telefonu.
- **Układ desktop (≥ 900 px):** dwie kolumny: po lewej lepka karta „Twoja wizyta” (usługa, czas i cena, osoba, termin, przycisk), po prawej pasek tygodnia i grupy godzin w siatce 5 kolumn. Dolny pasek ukryty.
- **Dzień:** przycisk z krótką nazwą dnia, dużym numerem (serif) i podpisem „N wolnych” / „brak wolnych” / „zamknięte”. Niedostępny dzień: obrys przerywany i szary tekst **oraz** podpis tekstowy (nie tylko kolor). Wybrany: tło terakota, biały tekst.
- **Godzina:** przycisk ≥ 44 px wysokości, obrys, tło `surface`; wybrana: tło terakota + biały tekst + `aria-pressed="true"`. **Zajęte godziny nie są pokazywane**; nagłówek grupy podaje liczbę wolnych („5 wolnych”); gdy grupa pusta: tekst „brak wolnych godzin” zamiast pustej siatki.
- **Łuk słońca:** mały SVG (półokrąg + kropka akcentowa; pozycja kropki: lewa rano, górna w południe, prawa wieczorem), `aria-hidden`, nośnik treści jest nagłówek tekstowy.
- **Dostępność:** `section` z `aria-labelledby` na grupę; pasek tygodnia jako lista przycisków z `aria-pressed`; strzałki i Enter/Spacja, widoczny fokus (obrys 2 px terakota, odstęp 3 px); stan ładowania i brak terminów jako opisany tekst (`role="status"`); kontrast tekstu ≥ 4,5:1 (sprawdzić audytem).
- **Poza wzorcem referencji:** bez emoji, bez przełącznika 12/24 h, bez wyświetlania strefy czasowej (Europe/Warsaw), bez banera cookies (demo bez cookies i analityki).
- Później (nie w pierwszym plasterku): element „Najbliższy wolny termin” nad grupami (z wariantu C).

## Zakazy (anty-AI-slop)
- Bez gradientów fiolet–niebieski/fiolet–róż i bez glassmorphism
- Bez wyśrodkowanego hero z hasłem + 2 przyciskami jako domyślnego układu
- Bez sekcji „3 karty z ikoną i krótkim tekstem”
- Bez Inter/Roboto/Poppins jako jedynego fontu
- Bez emoji w nagłówkach, przyciskach i kalendarzu
- Zaokrąglenia: tylko wartości z tokenów, nie wszystko „rounded-2xl”
- Bez sztucznych logotypów klientów, opinii, gwiazdek i liczb („107 tys. wizyt dziś”)
- Bez słów: bezproblemowy, rewolucyjny, odblokuj, przenieś na wyższy poziom, innowacyjny, kompleksowy, w dzisiejszym dynamicznym świecie
- Bez kopiowania układu, ikon, kolorów i tekstów ze stron referencyjnych

## Mobile-first (obowiązkowe)
- Projektuj i koduj od 360–390 px w górę; zrzuty najpierw mobilne (uwaga: headless Chrome renderuje min. 500 px, prawdziwy pomiar 390 px robimy na emulatorze/symulatorze).
- Najważniejsze (wybór godziny i przycisk „Dalej”) w pierwszym ekranie; cele dotykowe ≥ 44 px; stały pasek akcji w zasięgu kciuka.
- Lighthouse i Core Web Vitals w trybie mobilnym ≥ 95; LCP < 2,5 s, CLS < 0,1 (rezerwuj miejsce na siatkę godzin przy ładowaniu terminów, bez skoków układu).

## Dostępność (ma pierwszeństwo przed efektownością)
WCAG 2.1/2.2 AA: kontrast, fokus, klawiatura, etykiety, `prefers-reduced-motion`, opis stanów dla czytnika ekranu.
