# DESIGN: Studio Lumi: Lumi Cloud (A5)

## Kierunek
Bez nowych wariantów: Lumi Cloud używa systemu wizualnego Lumi z A1 (`site/DESIGN.md`) i A2 (`bookings/DESIGN.md`) i przenosi go z witryny do gęstego back-office. Ta sama terakota, krem i ciemny brąz, te same fonty, ale więcej danych na ekranie, mniej powietrza i żadnych dekoracji. Zasada: recepcja pracuje w tym cały dzień, więc liczy się czytelność, przewidywalność i szybkość, nie efekt.

## Tokeny (z A1/A2, bez zmian wartości)
- Kolory: surface `#FFF8F6`, low `#FFF1EB`, mid `#FFEAE1`, high `#FFE2D6`, highest `#FADDD0`, tekst `#271811`, tekst drugorzędny `#54433C`, obrys `#87736B`, linia `#DAC1B8`, akcent terakota `#9E4F2A` (przyciski główne, słupki wykresów, pasek wizyty), tekst akcentowy `#803815` (linki, kontrast AA), ciemny brąz `#3E2D24` (baner demo).
- Nowe tylko dla stanów back-office: ok `#2F5D3A` na `#E6F0E6` (zakończona), ostrzeżenie `#7A4A00` na `#FCEBC8` (nieobecność, niski stan), błąd `#9B2C1F` na `#FBE3DE` (odwołana, błędy formularza). Każda para ma kontrast ≥ 4,5:1.
- Fonty lokalne (woff2 z A2, podzbiory latin i polskie znaki): EB Garamond 400 do nagłówków i liczb KPI, DM Sans (zmienna grubość) do wszystkiego innego. Bez zewnętrznych CDN.
- Typografia: tekst 15/24, tabele 14, etykiety 12 wersalikami z rozstrzeleniem 0,08 em, nagłówki h1 30/36, h2 22/30. Liczby w tabelach i wykresach `tabular-nums`.
- Zaokrąglenia: 4 px (przyciski, pola, wizyty w kalendarzu), 8 px (karty, tabele). Nic więcej.
- Ruch: 300 ms, `cubic-bezier(0.22, 0.7, 0.2, 1)`, tylko kolor tła przy najechaniu; `prefers-reduced-motion` wyłącza przejścia.
- Fokus: podwójny pierścień (tło + terakota), zawsze widoczny przy klawiaturze.

## Układ
- **Powłoka:** na telefonie pasek górny z przyciskiem „Menu”, marką, siecią i dzwonkiem powiadomień; menu otwiera się na pełny ekran. Od 1024 px stała kolumna nawigacji 232 px po lewej, przycisk „Menu” znika.
- **Baner demo** nad wszystkim: jedno zdanie, ciemny brąz, bez zamykania.
- **Nagłówek strony:** h1 w serifie, pod nim kontekst (salon, data, okres), główna akcja po prawej („Nowa wizyta”).
- **Tabele:** na telefonie każdy wiersz układa się w stos „etykieta: wartość”, więc nie ma przewijania w poziomie przy 320 px. Szerokie tabele na desktopie mają własny obszar przewijania z fokusem.
- **Formularze:** etykieta nad polem, błąd pod polem w kolorze błędu i w `aria-describedby`, `aria-invalid` na polu z błędem.

## Komponenty back-office
- **Kalendarz dnia (recepcja, kierowniczka):** stylistki jako kolumny, wiersze co 15 minut, godziny po lewej, nagłówki kolumn przyklejone przy przewijaniu. Wizyta to blok z paskiem terakoty po lewej: godzina, klientka, usługa. Od 900 px siatka, poniżej lista wizyt pogrupowana po stylistkach (siatka na 390 px byłaby nieczytelna).
- **Mój dzień (stylistka, 390 px):** karty wizyt w kolejności, godzina, klientka, usługa i cena, status słowem (nie tylko kolorem), przyciski „Zakończona” i „Nieobecność” o wysokości 44 px. Mały łuk słońca przy godzinie pokazuje porę dnia (motyw z A1), ukryty dla czytników ekranu.
- **Wybór godziny:** zamiast wpisywania godziny lista wolnych terminów jako przyciski-radia, pogrupowane „Rano / Po południu / Wieczorem”; pod polem daty pełna polska nazwa dnia („piątek, 11 grudnia”). Pusty dzień ma jedno zdanie z powodem (minął, salon zamknięty, brak wolnych) i podpowiedzią, co zrobić.
- **Edycja w miejscu (usługi, zespół, salony):** jeden formularz nad listą do dodawania i edycji, przyciski „Edytuj: <nazwa>” z pełną nazwą dla czytnika ekranu; archiwizacja z potwierdzeniem, bez usuwania.
- **KPI:** cztery karty (2 × 2 na telefonie), liczba w EB Garamond, etykieta wersalikami, jedno zdanie wyjaśnienia.
- **Wykresy:** poziome słupki jako HTML (etykiety mają prawdziwy rozmiar na telefonie), pionowe jako SVG; wszystkie ukryte przed czytnikiem ekranu, a pod każdym „Pokaż dane w tabeli” z tymi samymi liczbami. Jeden kolor (terakota), zero dni w kolorze linii. Bez legend, siatek i animacji.
- **Statusy:** plakietka z tekstem („Umówiona”, „Zakończona”, „Nieobecność”, „Odwołana”, „niski stan”), kolor tylko wspiera.
- **Komunikaty:** po akcji pasek `role="status"` z jednym zdaniem („Zapisano: Zakończona”); błędy domenowe (zajęty termin, za mało na stanie) przy polu, którego dotyczą.
- **Panel platformy (`/admin`):** Filament z kolorem głównym `#9E4F2A` i marką „Lumi Cloud · platforma”; poza tym domyślny wygląd Filament, bo to narzędzie operatora, nie produkt dla salonu.

## Język interfejsu
Polski, naturalny, krótki, w formie, której używa recepcja: „Nowa wizyta”, „Zapisz ruch”, „Do zamówienia”, „Mój dzień”. Rodzaj żeński dla ról (większość zespołów salonów), ale „klientka lub klient” tam, gdzie chodzi o osobę z zewnątrz. Daty po polsku („piątek, 11 grudnia”), kwoty „1 234,56 zł” z twardą spacją.

## Zakazy (anty-AI-slop, jak w A2)
- Bez gradientów fiolet–niebieski i fiolet–róż, bez glassmorphism, bez cieni pod kartami
- Bez sekcji „3 karty z ikoną i krótkim tekstem” i bez ilustracji „ludzik z wykresem”
- Bez Inter/Roboto/Poppins
- Bez emoji w nagłówkach, przyciskach, statusach i SMS-ach
- Zaokrąglenia tylko z tokenów
- Bez zmyślonych opinii, logotypów klientów i liczb marketingowych
- Bez słów: bezproblemowy, rewolucyjny, odblokuj, przenieś na wyższy poziom, innowacyjny, kompleksowy, inteligentny
- Wykresy bez 3D, bez kołowych, bez wielu kolorów dla jednej serii

## Mobile-first
- Pulpit właścicielki i „Mój dzień” zaprojektowane od 390 px; każdy ekran bez przewijania w poziomie przy 320 px (sprawdzane w teście a11y).
- Cele dotykowe ≥ 44 px; główna akcja w pierwszym ekranie.
- Lighthouse mobile ≥ 95 dla wydajności, dostępności i dobrych praktyk; SEO świadomie niższe (`noindex`).

## Dostępność
WCAG 2.2 AA: kontrast, widoczny fokus, link „Przejdź do treści”, nawigacja `aria-current`, etykiety pól, błędy powiązane z polami, statusy tekstem, tabele z nagłówkami `scope="col"`, wykresy z tabelą, `prefers-reduced-motion`. axe na 24 ekranach i stanach przy 320, 390 i 1440 px: 0 naruszeń. Ręczny przegląd VoiceOver zaplanowany razem z innymi etapami.
