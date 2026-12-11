# Brief: Studio Lumi: Lumi Cloud (A5)

> Przyjęty 2026-12-10 (koordynator za zgodą autora).

## Cel
Pokazać, jak wygląda oprogramowanie do prowadzenia **sieci** salonów: jedna właścicielka, kilka lokali, wspólna baza klientek, kalendarz każdej stylistki, magazyn w każdym salonie, raporty i abonament. Etap zamyka historię Lumi: od strony (A1), przez rezerwacje (A2), sklep (A3) i aplikację klientki (A4), do systemu, na którym taka sieć mogłaby pracować.

## Odbiorcy
- **Właścicielka sieci salonów** (fikcyjna Joanna Lis, 3 salony w Warszawie): chce widzieć przychód i obłożenie wszystkich salonów w jednym miejscu, wiedzieć, czego brakuje na półkach, i nie płacić za SMS-y, których nikt nie wysłał. Ocenia, czy takiemu systemowi można zaufać.
- **Rekruter lub tech lead czytający kod:** sprawdza, czy autor umie zbudować wielodostępny SaaS: izolację danych, współbieżność, kolejki, płatności, testy, wdrożenie. Czyta `docs/adr/`, testy i migracje.
- **Persony w aplikacji:** kierowniczka salonu (zespół, usługi, magazyn swojego salonu), recepcja (kalendarz, klientki, SMS-y), stylistka („mój dzień” na telefonie).

## Zakres: MVP (zbudowane)
1. **Wielodostępność:** dwie sieci w jednej bazie, izolacja w aplikacji, w bazie (klucze złożone) i w testach (każdy model, każda trasa).
2. **Role i uprawnienia:** właścicielka, kierowniczka, stylistka, recepcja; polityki na każdej akcji, macierz uprawnień w testach.
3. **Kalendarz:** dzień salonu ze stylistkami w kolumnach, nowa wizyta i przeniesienie przez wybór z listy wolnych godzin (siatka 15 min, godziny otwarcia, czas usługi, bez przeszłości, opcja „Dowolna stylistka”), zamknięcie (zakończona, nieobecność, odwołana), „mój dzień” stylistki; podwójnej rezerwacji nie przepuszcza baza.
4. **Klientki:** lista z wyszukiwaniem, karta z historią wizyt, dodawanie i edycja.
5. **Usługi, zespół, salony:** dodawanie, edycja i archiwum usług (archiwalne znikają z umawiania, zostają w historii), ceny i czasy per salon; dodawanie i edycja osób (rola, salon, kontakt, konto aktywne lub wyłączone) z ochroną ostatniej właścicielki i kont demo; edycja salonów z godzinami otwarcia; limity planu z jasnym komunikatem.
6. **Magazyn:** stany per salon, dostawa, sprzedaż, przesunięcie, inwentaryzacja, automatyczne zużycie przy zamknięciu usługi, historia ruchów, progi i powiadomienia o niskim stanie.
7. **Raporty:** przychód (salony, dni), obłożenie stylistek, najczęstsze usługi, wartość i zużycie magazynu, nieobecności; eksport CSV w kolejce z powiadomieniem.
8. **Abonament:** plany Start / Salon / Sieć z limitami, Stripe Checkout i portal klienta w trybie testowym, webhook z podpisem; bez kluczy zmiana planu jest wyłączona, a reszta działa; krótka notka dla administratora i `make stripe-prices` / `make stripe-listen` do lokalnej próby.
9. **SMS:** przypomnienia dzień przed wizytą z harmonogramu i kolejki, bez duplikatów, w limicie planu; „Skrzynka SMS (demo)” zamiast prawdziwej bramki.
10. **Panel platformy:** Filament pod `/admin`: sieci, plany, okresy próbne, subskrypcje; demo admin tylko do odczytu.
11. **Demo:** logowanie jednym kliknięciem w 4 rolach, baner demo, `noindex`, nocny reset do złotego stanu.
12. **Jakość i wdrożenie:** testy (Pest, Vitest, Playwright, axe), Larastan, CI, gotowy stos serwerowy z próbą generalną.

## Później (poza MVP)
- PostgreSQL Row Level Security jako druga bariera izolacji (ADR 0002).
- Rezerwacja online przez klientki (połączenie z A2/A4) i grafik pracy stylistek (urlopy, przerwy); dziś dostępność = godziny otwarcia salonu.
- Prawdziwa bramka SMS (SMSAPI) z kontem i umową; zgody marketingowe i SMS-y promocyjne.
- Zamówienia do hurtowni z listy „Do zamówienia”, dostawcy i ceny zakupu w czasie.
- Prowizje stylistek, rozliczenie kasy dnia, integracja z kasą fiskalną i fakturami.
- Dwuetapowe logowanie, zaproszenia mailem do zespołu, reset hasła.
- Eksport do Excela i raporty porównawcze rok do roku; wykresy w czasie rzeczywistym.
- Ręczny przegląd VoiceOver (razem z pozostałymi etapami).
- Wersja angielska interfejsu.

## Poza zakresem (non-goals)
- Prawdziwe płatności, prawdziwe SMS-y i prawdziwe dane osobowe.
- Subdomena lub domena na sieć, white-label.
- Aplikacja mobilna natywna (telefon obsługuje przeglądarka).
- Księgowość, kadry, płace.

## Kryteria sukcesu
- Osoba z sieci A nigdy nie widzi danych sieci B: 0 błędów w testach izolacji wszystkich modeli i tras.
- 8 równoległych prób zarezerwowania tego samego terminu: dokładnie 1 sukces. 8 równoległych sprzedaży ponad stan: stan nigdy poniżej zera.
- Przypomnienie wysłane najwyżej raz, nawet przy powtórzeniu zadania.
- Każdą rolę da się obejrzeć w mniej niż minutę, bez zakładania konta; żadna rola nie widzi linku, którego nie może otworzyć (crawler ról: 0 odpowiedzi 403/404/500).
- axe: 0 naruszeń przy 320, 390 i 1440 px; Lighthouse mobile ≥ 95 (wydajność, dostępność, dobre praktyki).
- CI zielone: Pint, Larastan 6, Pest, Vitest, typy, build, audyt zależności bez high/critical.
- Stos serwerowy mieści się w ok. 1,25 GB limitów pamięci i wraca do złotego stanu w kilka sekund.
