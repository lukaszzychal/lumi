# Brief: Studio Lumi: Rezerwacje (WordPress) (A2)

> Etap 1 gotowy 2026-11-04 (autor wybrał: metafora „Dzień w oknie salonu”, pełny zakres z planu, design z A1, tylko PL). Stan bramek: `STATUS.md`.

## Cel i odbiorca
- **Cel biznesowy:** koniec telefonów w trakcie zabiegu i mniej nieodwołanych wizyt (argument z planu dla etapu A2). Klientka sama wybiera usługę, osobę i wolny termin o dowolnej porze.
- **Odbiorca demo:** właściciel małej firmy usługowej, który ocenia, czy może mu to wdrożyć (ścieżka „od wizytówki do SaaS”); drugorzędnie rekruter oceniający jakość pluginu i testów.
- **Persony (fikcyjne):**
  - *Właścicielka salonu* (3 osoby w zespole): chce zmieniać cennik, godziny, grafik i urlopy bez programisty, widzieć wizyty na dziś i w tygodniu.
  - *Klientka*: telefon w ręku, umawia się wieczorem, chce zobaczyć wolne terminy i dostać potwierdzenie oraz możliwość odwołania.

## Metafora (decyzja)
„Kalendarz jak światło w oknie salonu: dzień ma swoją oś, a wolne terminy to plamy światła.” Wynika z metafory ścieżki Lumi („Poranne światło w oknie salonu”).
- Paleta i typografia z A1 (terakota, krem, ciemny brąz; EB Garamond + DM Sans).
- Slot = jasna plama na osi dnia (rano, południe, wieczór); zajęte terminy przygaszone.
- Ruch: spokojne wypełnianie osi dnia własną krzywą, bez sprężyn; pełna treść i funkcja bez animacji (`prefers-reduced-motion`).

## Zakres (decyzja)
Realizujemy w pionowych plasterkach; każdy kończy się działającym dowodem i testami. Kolejność jest też planem cięcia, gdyby czas się skończył (od końca).
1. Logika wolnych terminów jako **czysty moduł PHP** (czas usługi, przerwy, grafik, kolizje) + testy PHPUnit przed UI.
2. Własne typy wpisów (usługa, pracownik, rezerwacja) i endpointy REST z uprawnieniami i nonce.
3. Motyw blokowy FSE z designu A1 (strona salonu edytowalna: cennik, galeria, godziny) + ekran rezerwacji.
4. Ścieżka klientki: usługa → pracownik → wolny termin → dane → potwierdzenie mailem; brak podwójnych rezerwacji.
5. Grafik pracy każdej osoby, urlopy i dni wolne.
6. Przypomnienie dzień wcześniej i link do odwołania wizyty.
7. Panel: lista wizyt na dziś i widok tygodnia.
8. Synchronizacja z Google Calendar pracownika (sandbox).
9. Blog z poradami (SEO).
- **Poza zakresem:** płatności i sklep (A3), aplikacja klientki z kontem (A4), wiele salonów (A5), tryby „grupa z limitem” i „obiekt na doby” (warianty pluginu D1–D2, później). Wersja językowa: **tylko PL**.

## Treści (inwentarz)
| Element | Status |
|---|---|
| Marka, adres, godziny (pn–pt 9–19, sob 9–15), telefon | zastępnik demo, z A1 (`wizytowka-v2/src/config.ts`), fikcyjne |
| Usługi: 8 pozycji z czasem i ceną (np. strzyżenie damskie 60 min od 120 zł, męskie 40 min od 80 zł, balayage 3,5 godz. od 420 zł, manicure hybrydowy 75 min 110 zł) | zastępnik demo, z A1 (`pl.ts`, sekcja `prices`) |
| Zespół: 3 osoby (A1 wspomina fotel „Jakub”) | **do uzupełnienia:** 3 fikcyjne osoby z rolami i usługami, które wykonują (propozycja w ADR/designie) |
| Zdjęcia | z A1 (Stitch, ryzyko licencji zaakceptowane przez autora); ewentualne nowe wg `docs/CREDITS.md` |
| Teksty ekranu rezerwacji i maili | do napisania: **3 opcje nagłówków z rekomendacją** w etapie designu (autor wybiera) |
| Polityka prywatności | przykładowa (fikcyjna firma), z zapisem, jakie dane zbiera formularz |

## Metryki sukcesu
- Lighthouse mobile ≥ 95 w 4 kategoriach (ekran rezerwacji i strona główna); LCP < 2,5 s, CLS < 0,1.
- WCAG 2.1/2.2 AA, w tym obsługa kalendarza z klawiatury i czytnikiem ekranu.
- **Brak podwójnych rezerwacji** (test wyścigu: dwie równoległe rezerwacje tego samego slotu kończą się jedną).
- Testy PHPUnit logiki wolnych terminów (granice godzin, przerwy, urlopy, strefa czasowa i zmiana czasu).
- REST: wszystkie endpointy z kontrolą uprawnień i nonce; plugin instalowalny z pliku ZIP; zero wyników krytycznych w audycie bezpieczeństwa.

## Ograniczenia i zasady
- **Mobile-first** (390 px najpierw; główny przycisk „Umów wizytę” widoczny w pierwszym ekranie na najmniejszym telefonie).
- **Indeksowanie wyłączone** (`noindex`, `robots.txt` Disallow, baner „demo”); SEO/GEO/AI-SEO przygotowane, niekoniecznie wdrożone.
- Dane fikcyjne; SMS i Google Calendar tylko w trybie testowym/sandbox; formularz bez prawdziwych danych osobowych w demie.
- Adres: `lumi-rezerwacje.lukaszzychal.dev`; stopka linkuje do huba (`docs/DOMAINS-AND-LINKING.md`).
- Stack zgodnie z `docs/STACK-DECISION.md` (klasa K3: plugin WP, logika w czystym module).

## Ryzyka i pytania otwarte
- **Czas:** pełny zakres z planu to 9 plasterków; plan podaje 2–3 tygodnie. Zasada cięcia: jeśli brakuje czasu, odpadają od końca (blog, GCal, panel); rdzeń (1–4) i grafik (5) zostają.
- **Hosting WordPressa dla demo** nierozstrzygnięty: Cloudflare Pages nie hostuje PHP. Propozycje: `docs/HOSTING-VPS.md` (autor jeszcze decyduje). Do czasu decyzji budujemy lokalnie w Dockerze.
- **Strefa czasowa i zmiana czasu** (Europe/Warsaw) w obliczaniu slotów: osobne testy.
- **Utwardzenie WordPressa** po wystawieniu publicznie (aktualizacje, logowanie, kopie zapasowe).
- Pytania do ADR: własne tabele czy CPT dla rezerwacji; Vue jako blok Gutenberga czy czysty JS; Timber/Twig tak/nie.

## Następny krok
Etap 2: referencje i system designu (`DESIGN.md`) z użyciem `top-design` i `frontend-design`, na bazie designu A1. Agent proponuje, autor wybiera; nowego designu nie generujemy.
