# Role i uprawnienia

Macierz: co każda rola może zrobić z każdym zasobem. Polityki (`app/Features/*/*Policy.php`) i ekrany trzymają się tej tabeli. Akcja niedozwolona nie ma przycisku, a wymuszona adresem lub żądaniem dostaje 403 (cudza sieć: 404). Akcja chroniona w demo ma przycisk wyłączony, z powodem obok.

Skróty: **W** właścicielka (cała sieć), **K** kierowniczka (jej salon), **S** stylistka (jej wizyty), **R** recepcja (jej salon), **P** konto panelu platformy (`/admin`, tylko odczyt). „swój” oznacza salon, do którego osoba jest przypisana.

## Zasada „usuń albo zachowaj historię”

Jeden przycisk usuwania na wierszu. Serwer decyduje, czy rekord znika, czy zostaje w innym stanie, bo wskazuje na niego historia. Etykieta i notka mówią o tym przed kliknięciem.

| Zasób | Bez historii | Z historią (co blokuje usunięcie) |
|---|---|---|
| Produkt | usuwany | archiwum (ruchy magazynu albo receptura usługi) |
| Usługa w katalogu | usuwana | archiwum (umówione kiedyś wizyty) |
| Kategoria usług | usuwana | przycisk wyłączony, dopóki są w niej usługi |
| Usługa w ofercie salonu | usuwana z oferty | katalog i wizyty zostają |
| Osoba z zespołu | usuwana | konto wyłączone (wizyty jako stylistka) |
| Salon | usuwany | zamknięty: znika z kalendarzy, formularzy i limitu planu, historia i raporty zostają |
| Klient | karta usuwana | anonimizacja (RODO): imię, telefon, e-mail, notatki i treść SMS-ów znikają, wizyty zostają |
| Wizyta | usuwana tylko odwołana | zakończona i nieodbyta zostają; odwołana z wysłanym SMS-em też |
| Eksport CSV | usuwany z plikiem | nie dotyczy |

## Macierz

| Zasób | Akcja | W | K | S | R | P |
|---|---|---|---|---|---|---|
| Salony | lista | wszystkie | swój | – | – | odczyt w panelu |
| | dodaj (limit planu) | tak | – | – | – | – |
| | edytuj | tak | swój | – | – | – |
| | usuń / zamknij, otwórz ponownie | tak | – | – | – | – |
| Zespół | lista | cała sieć | swój salon | – | – | – |
| | dodaj (limit planu) | każda rola | stylistka, recepcja w swoim | – | – | – |
| | edytuj, wyłącz | każdy | stylistki i recepcja swojego | – | – | – |
| | usuń (bez wizyt) | każdy oprócz siebie i ostatniej właścicielki | stylistki i recepcja swojego | – | – | – |
| Kategorie usług | dodaj, zmień nazwę, usuń pustą | tak | – | – | – | – |
| Katalog usług | zmień nazwę i kategorię, archiwizuj, przywróć, usuń | tak | – | – | – | – |
| | dodaj nową pozycję przy dodawaniu do salonu | tak | tak | – | – | – |
| Oferta salonu | lista | każdy salon | swój | – | – | – |
| | dodaj, cena i czas, „można umówić”, usuń z oferty | tak | swój | – | – | – |
| Produkty | lista | tak | tak | – | – | – |
| | dodaj, edytuj, archiwizuj, przywróć, usuń | tak | – | – | – | – |
| | progi niskiego stanu | każdy salon | swój | – | – | – |
| Magazyn | stany, historia | każdy salon | swój | – | – | – |
| | dostawa, sprzedaż, przesunięcie, inwentaryzacja | każdy salon | swój | – | – | – |
| Klienci | lista, karta | wszyscy | swój salon | – | swój salon | – |
| | dodaj, edytuj | tak | swój salon | – | swój salon | – |
| | usuń / anonimizuj (RODO) | tak | swój salon | – | swój salon | – |
| Wizyty | kalendarz salonu, rezerwacja | każdy salon | swój | – | swój | – |
| | „Mój dzień” | – | – | tak | – | – |
| | podgląd | każdy salon | swój | swoje | swój | – |
| | edytuj (usługa, stylistka, termin, notatka) | tak | swój | – | swój | – |
| | odwołaj | tak | swój | – | swój | – |
| | zakończona / nie przyszła | tak | swój | swoje | swój | – |
| | usuń odwołaną | tak | swój | – | – | – |
| Raporty | podgląd | sieć | swój salon | – | – | – |
| Eksport CSV | zleć, pobierz własny, usuń własny | tak | tak | – | – | – |
| SMS (skrzynka demo) | podgląd | sieć | swój salon | – | swój salon | – |
| Powiadomienia | czytaj, oznacz, usuń przeczytane | własne | własne | własne | własne | – |
| Abonament | podgląd, Checkout i portal (tryb testowy) | tak | – | – | – | – |
| Panel platformy | sieci, plany, subskrypcje | – | – | – | – | odczyt |

Skrzynka SMS to dziennik: wiadomości wysyła harmonogram, więc nie ma w niej dodawania ani edycji. Raportów się nie edytuje.

## Ograniczenia demo

- Konta czterech person i konto panelu platformy: przycisk „Usuń” jest wyłączony z powodem „Konto demo: nie można usunąć.”. E-maila, roli, salonu ani stanu konta nie da się zmienić; imię i telefon tak.
- Salony z danych startowych: przycisk „Usuń”/„Zamknij salon” jest wyłączony z powodem „Salon demo: nie można go usunąć ani zamknąć.”.
- Sieci nie da się usunąć. Konto panelu platformy tylko czyta.
- Pozostałe dane (klienci, produkty, usługi, wizyty) wolno zmieniać i usuwać; co noc o 3:00 `lumi:demo-reset` przywraca stan początkowy.

## Logowanie

- `/logowanie` działa zawsze, także dla zalogowanej osoby. Wybór persony albo zalogowanie formularzem najpierw kończy poprzednią sesję, również sesję panelu platformy.
- Konto panelu platformy na stronie aplikacji salonu jest przekierowywane do `/admin`, a nie dostaje 403.
- Strona błędu ma przyciski „Wróć na start”, „Logowanie” i „Wyloguj”.
- Dane testowe są na stronie logowania i na stronie logowania panelu: e-maile person, wspólne hasło `lumi-demo` i konto `platforma@lumi-cloud.test` (tylko odczyt).
