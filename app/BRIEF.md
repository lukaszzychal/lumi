# Brief: Studio Lumi: Klientka (A4)

> Przyjęty 2026-12-10 (decyzje koordynatora za zgodą autora, ADR 0001–0006).

## Cel i odbiorca
- **Cel biznesowy:** własna aplikacja salonu bez prowizji pośrednika. Klientka widzi swoje wizyty i punkty, salon przypomina o wizycie powiadomieniem, a właścicielka widzi liczby, które pomagają planować grafik.
- **Odbiorca demo:** właścicielka małego salonu, która płaci prowizje aplikacjom rezerwacyjnym; drugorzędnie rekruter (PWA, API, bezpieczeństwo sesji, testy).
- **Persony (fikcyjne):**
  - *Stała klientka*: telefon w ręku, chce sprawdzić, kiedy ma wizytę, odwołać ją bez dzwonienia i umówić się znowu u tej samej osoby.
  - *Właścicielka*: raz w tygodniu patrzy, ile było wizyt, które usługi idą najlepiej, ile osób wraca i kiedy jest najwięcej pracy.

## Zakres MVP
- Logowanie kodem z e-maila (bez hasła), demo: dwa przyciski wejścia i podgląd wysłanego maila.
- Start: najbliższa wizyta (dodanie do kalendarza, odwołanie zgodnie z zasadami A2), saldo punktów, „Umów ponownie” i „Umów nową wizytę” (rezerwacja w aplikacji na silniku A2).
- Historia wizyt z A2, punkty i nagrody (wymiana na kod do pokazania w salonie).
- Powiadomienia Web Push: przypomnienie o wizycie i powiadomienie testowe, ustawienia.
- Konto: eksport danych (JSON), usunięcie konta (anonimizacja), wylogowanie.
- Statystyki właścicielki: wizyty w tygodniach, szacowany przychód, odsetek powracających klientek, najczęstsze usługi, odsetek odwołań, godziny szczytu; dane zbiorcze, bez danych osobowych, wykresy z tabelą.
- PWA: instalacja, ikony marki, powłoka offline, komunikat offline na ekranach z danymi, informacja o nowej wersji.

## Później (poza MVP)
- Rezerwacja wewnątrz aplikacji z danymi z konta (teraz link do kreatora A2).
- Nagrody wymieniane w kasie salonu (teraz kod do pokazania).
- Push o punktach po wizycie (przełącznik jest, wysyłka w zadaniu godzinnym później).

## Poza zakresem
- Płatności, sklep (A3), wiele salonów (A5), aplikacje natywne ze sklepów, SMS.
- Indeksowanie w wyszukiwarkach (demo ma noindex).

## Miary sukcesu
- Lighthouse mobile: wydajność, dostępność i dobre praktyki ≥ 95, aplikacja instalowalna.
- axe: 0 naruszeń na każdym ekranie przy 320, 390 i 1440 px.
- Logowanie i wymiana punktów odporne na nadużycia (limity, brak IDOR, brak ujemnego salda) i pokryte testami.

## Ryzyka
- Push na iPhonie działa tylko po dodaniu aplikacji do ekranu początkowego: ekran ustawień mówi to wprost.
- Punkty liczone z ceny katalogowej „od”, nie z kwoty zapłaconej (ADR 0004).
