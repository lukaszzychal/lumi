# Galeria zrzutów: Studio Lumi, rezerwacje (A2)

Zrzuty wszystkich scenariuszy aplikacji do galerii w portfolio, z **dwóch stron**: klient (strona publiczna) i administrator (panel wizyt, cennik i zespół w wp-admin). To same strony, bez paska adresu przeglądarki.

- **desktop:** 1440 px, skala 1,5 (pliki 2160 px szerokości); **mobile:** emulacja telefonu 390 px, skala 2 (780 px).
- Dane są fikcyjne (fikcyjny salon, adresy `example.com`), strona nosi baner „Demo”.
- Zrzuty powstają skryptem, więc można je odtworzyć po zmianach w wyglądzie: `make up` i `make gallery` (używa zainstalowanego Chrome i Playwright; po przebiegu usuwa rezerwacje testowe i odtwarza dane demo).
- Zrzut 12 (mail): Mailpit pokazuje tylko wiadomość (bez listy innych maili), a lokalny adres w linku odwołania jest skrócony do „https://…/odwolanie/?token=…” (zmiana tylko na obrazie, żeby nie pokazywać adresu lokalnego).
- Zrzuty 20–29 (panel i wp-admin) pokazują pasek i menu WordPressa. Nie ma w nich adresów URL.

| Nr | Scenariusz | Ekran | Desktop | Telefon |
|---|---|---|---|---|
| 01 | Klient: pierwsze wrażenie | Strona główna Studio Lumi | [desktop](desktop/01-strona-glowna.png) | [mobile](mobile/01-strona-glowna.png) |
| 02 | Klient: cennik | Cała strona z cennikiem | [desktop](desktop/02-strona-glowna-cennik.png) | [mobile](mobile/02-strona-glowna-cennik.png) |
| 03 | Klient: rezerwacja | Krok 1: wybór usługi | [desktop](desktop/03-rezerwacja-krok1-usluga.png) | [mobile](mobile/03-rezerwacja-krok1-usluga.png) |
| 04 | Klient: rezerwacja | Krok 2: wybór osoby | [desktop](desktop/04-rezerwacja-krok2-osoba.png) | [mobile](mobile/04-rezerwacja-krok2-osoba.png) |
| 05 | Klient: rezerwacja | Krok 3: dzień i godzina (łuk światła) | [desktop](desktop/05-rezerwacja-krok3-termin.png) | [mobile](mobile/05-rezerwacja-krok3-termin.png) |
| 06 | Klient: rezerwacja | Wybrany termin i pasek „Dalej” | [desktop](desktop/06-rezerwacja-krok3-wybrany-termin.png) | [mobile](mobile/06-rezerwacja-krok3-wybrany-termin.png) |
| 07 | Klient: rezerwacja | Krok 4: dane klientki | [desktop](desktop/07-rezerwacja-krok4-dane.png) | [mobile](mobile/07-rezerwacja-krok4-dane.png) |
| 08 | Klient: błędy formularza | Walidacja formularza z czytelnymi komunikatami | [desktop](desktop/08-rezerwacja-krok4-walidacja.png) | [mobile](mobile/08-rezerwacja-krok4-walidacja.png) |
| 09 | Klient: rezerwacja | Wypełniony formularz ze zgodą | [desktop](desktop/09-rezerwacja-krok4-wypelnione.png) | [mobile](mobile/09-rezerwacja-krok4-wypelnione.png) |
| 10 | Klient: rezerwacja | Potwierdzenie rezerwacji | [desktop](desktop/10-rezerwacja-krok5-potwierdzenie.png) | [mobile](mobile/10-rezerwacja-krok5-potwierdzenie.png) |
| 11 | Klient: kolizja terminów | Termin zajęty przez kogoś innego: komunikat zamiast podwójnej rezerwacji | [desktop](desktop/11-kolizja-termin-zajety.png) | [mobile](mobile/11-kolizja-termin-zajety.png) |
| 12 | Klient: mail | Mail z potwierdzeniem i linkiem do odwołania | [desktop](desktop/12-mail-potwierdzenie.png) | [mobile](mobile/12-mail-potwierdzenie.png) |
| 13 | Klient: odwołanie | Odwołanie wizyty: szczegóły z linku | [desktop](desktop/13-odwolanie-szczegoly.png) | [mobile](mobile/13-odwolanie-szczegoly.png) |
| 14 | Klient: odwołanie | Wizyta odwołana, termin znów wolny | [desktop](desktop/14-odwolanie-gotowe.png) | [mobile](mobile/14-odwolanie-gotowe.png) |
| 20 | Administrator: panel wizyt | Panel: wizyty na dziś | [desktop](desktop/20-panel-dzis.png) | [mobile](mobile/20-panel-dzis.png) |
| 21 | Administrator: panel wizyt | Panel: dzień wg osób | [desktop](desktop/21-panel-dzien-wg-osob.png) | [mobile](mobile/21-panel-dzien-wg-osob.png) |
| 22 | Administrator: panel wizyt | Panel: tydzień z obłożeniem | [desktop](desktop/22-panel-tydzien.png) | [mobile](mobile/22-panel-tydzien.png) |
| 23 | Administrator: odwołanie z panelu | Panel: potwierdzenie odwołania wizyty | [desktop](desktop/23-panel-odwolanie-potwierdzenie.png) | [mobile](mobile/23-panel-odwolanie-potwierdzenie.png) |
| 24 | Administrator: odwołanie z panelu | Panel: wizyta odwołana, klientka dostaje wiadomość | [desktop](desktop/24-panel-wizyta-odwolana.png) | [mobile](mobile/24-panel-wizyta-odwolana.png) |
| 26 | Administrator: cennik | Administrator: lista usług salonu | [desktop](desktop/26-admin-uslugi.png) | – |
| 27 | Administrator: cennik | Administrator: edycja usługi (czas, przerwa, cena) | [desktop](desktop/27-admin-usluga-edycja.png) | – |
| 28 | Administrator: zespół | Administrator: zespół salonu | [desktop](desktop/28-admin-zespol.png) | – |
| 29 | Administrator: zespół | Administrator: grafik pracy i urlopy osoby | [desktop](desktop/29-admin-osoba-grafik.png) | – |

Kolejność scenariusza klienta: strona główna i cennik (01–02), rezerwacja w 5 krokach (03–10), kolizja terminu (11), mail (12), odwołanie (13–14). Administrator: panel dziś, wg osób, tydzień, odwołanie z panelu (20–24), cennik i zespół (26–29, tylko desktop).
