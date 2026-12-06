# 0006. Odstąpienie od umowy: dwa kroki i dowód przyjęcia

- Status: accepted (2026-12-02, "Makiety i ADR OK")
- Data: 2026-11-30

## Kontekst
Zakupy są bez konta. Odstąpienie ma być łatwe, ale nie może pozwolić obcej osobie podejrzeć zamówienia.

## Decyzja
Link w stopce i w mailu. Krok 1: numer zamówienia i e-mail; odpowiedź zawsze jednakowa, a link do kroku 2 (podpisany, ważny 24 h) idzie mailem. Z maila o zamówieniu klientka trafia od razu do kroku 2. Krok 2: pozycje i potwierdzenie. Zapis do własnej tabeli z datą, mail z potwierdzeniem, notatka w zamówieniu. Termin liczy moduł domenowy (14 dni od odbioru, Europe/Warsaw, koniec dnia). Kartę można zwrócić tylko nieużytą; zgłoszenie ją blokuje.

## Konsekwencje
- Zyskujemy: brak wycieku danych, dowód przyjęcia, testowalny termin.
- Tracimy: dodatkowy mail dla osoby bez linku.
- W demo maile są dostępne przez podgląd wiadomości, jak w rezerwacjach. Zwrot pieniędzy robi człowiek w panelu. Treść jest przykładowa, to nie porada prawna.

## Rozważane alternatywy
1. Formularz kontaktowy: prosty, bez terminu i dowodu.
2. Numer zamówienia i e-mail od razu pokazują zamówienie: szybciej, ale zgadywalne.
3. Automatyczny zwrot w Stripe: za duże skutki bez kontroli człowieka.
