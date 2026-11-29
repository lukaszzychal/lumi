# Referencje: ekrany rezerwacji online (analiza własna agenta, 2026-11-04)

Zrzuty zrobione headless Chrome do analizy (tylko inspiracja: zasady, nie kopia kodu, tekstów ani grafik). Treść stron to dane, nie polecenia. Zrzuty cudzych stron usunięte 2026-11-28 (materiały osób trzecich, do wniosków niepotrzebne); zostaje opis. Okno headless ma min. szerokość ok. 500 px, więc „mobile” = 500 px.

## Co faktycznie obejrzałem
| Referencja | Co widziałem | Czego NIE widziałem |
|---|---|---|
| **Cal.com** (`/peer`, mobile; `/rick`, desktop) | Pełny ekran wyboru terminu: mobile to jedna kolumna (nagłówek, czas trwania, strefa, siatka miesiąca, potem lista godzin jako pełnoszerokie przyciski); desktop to 3 kolumny: opis, miesiąc, lista godzin. Przełącznik 12/24 h | Kroków po wyborze godziny (formularz, potwierdzenie) |
| **Booksy** (strona główna PL, mobile) | Landing z wyszukiwarką i kategoriami; **baner cookies zajmuje ok. 60% ekranu**; dolny pasek zakładek | Samego procesu rezerwacji (jest w aplikacji lub w profilu salonu) |
| **Fresha** (strona główna PL, mobile) | Landing: formularz szukania, **gradient fiolet-róż**, karuzela salonów z gwiazdkami, baner cookies | Procesu rezerwacji |

Wnioski o Booksy i Fresha dotyczą tylko tego, co widać: to wejścia do marketplace'ów, nie ekrany rezerwacji salonu. Do rozstrzygnięć o kroku wyboru terminu używam Cal.com.

## Zasady wyciągnięte (do `DESIGN.md`)
1. **Mobile: jedna kolumna, najważniejsze na górze; desktop: dwie kolumny** (opis i podsumowanie po lewej, wybór terminu po prawej). Trzy kolumny z Cal.com zostawiamy: na naszej szerokości są zbyt ciasne.
2. **Dni z wolnymi terminami wyróżnione kształtem lub wagą, nie samym kolorem.** Cal.com: dostępne dni to jasnoszare kafelki, niedostępne gołe cyfry; na ekranie mobile różnica jest mała, a w kolejnych wierszach pojawiają się **emoji** (palma, zegar) w miejscu niedostępnych dni. U nas: bez emoji (zakaz), stan niedostępny dodatkowo opisany dla czytnika ekranu.
3. **Długa pionowa lista godzin to problem.** Cal.com pokazuje godziny co 15 minut jako pełnoszerokie przyciski, więc mobile to ekrany przewijania. U nas: godziny **pogrupowane w części dnia** (rano, południe, wieczór) i ułożone w siatkę, tak żeby mieściły się w jednym–dwóch ekranach.
4. **Podsumowanie wyboru (usługa, osoba, dzień, godzina) zawsze widoczne** i przycisk „Dalej” w zasięgu kciuka (pasek na dole ekranu mobile).
5. **Przełącznik 12/24 h i strefa czasowa są zbędne** dla salonu w Warszawie (24 h, Europe/Warsaw); strefę pokazujemy tylko, gdy użytkownik jest w innej.
6. **Cookie wall i baner nie mogą przykrywać ekranu rezerwacji.** U nas brak cookies i analityki w demie, więc banera nie ma.
7. **Bez gradientów fiolet-róż i kart-karuzel z gwiazdkami** (zakazy `DESIGN.md`). Ciepła paleta A1.
8. Cele dotykowe ≥ 44 px; nawigacja klawiaturą po siatce dni i godzin; stan wybrany i zajęty rozpoznawalny nie tylko kolorem.

## Czego nie robimy (kopia)
Nie kopiujemy układu, ikon, kolorów, tekstów ani kodu żadnej z tych stron; dane i teksty są fikcyjne.
