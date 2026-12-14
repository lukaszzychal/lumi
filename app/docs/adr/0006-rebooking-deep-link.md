# 0006. „Umów ponownie”: link do rezerwacji A2 z wybraną usługą i osobą

- Status: superseded przez [0007](0007-in-app-booking.md) (2026-12-11). Wcześniej: accepted (2026-12-10, koordynator za zgodą autora; wybór opcji przez sesję A4)
- Data: 2026-12-10

## Kontekst
Z historii wizyt klientka chce umówić tę samą usługę u tej samej osoby.

## Opcje
1. **Link do strony rezerwacji A2 z `?usluga=<id>&osoba=<id>`; blok rezerwacji A2 zaczyna od wyboru terminu.** Mała, ogólna zmiana w `view.js` A2.
2. Rezerwacja w aplikacji przez `lumi/v1` (dostępność, zapis). Wymaga nonce WordPressa, przeniesienia całego kreatora (siatka godzin, pola dodatkowe jak karta podarunkowa A3, podgląd maili), drugiej kopii testów a11y.

## Decyzja
Opcja 1. Kreator A2 jest przetestowany (axe na 39 stanach, wyścig o slot, karta podarunkowa przez zaczepy), a link działa też bez sesji. Aplikacja otwiera go w tej samej karcie; po rezerwacji wizyta pojawia się w aplikacji, bo łączy ją adres e-mail. Nieznany numer usługi lub osoby w adresie jest ignorowany (kreator startuje od kroku 1).

## Konsekwencje
- Zyskujemy: jedna implementacja rezerwacji, mniej kodu, zero nowych ryzyk wyścigu.
- Tracimy: klientka wychodzi z aplikacji na stronę A2 i wpisuje dane jeszcze raz (A2 nie zna sesji A4). Do rozważenia później: wypełnienie imienia i e-maila z konta.
