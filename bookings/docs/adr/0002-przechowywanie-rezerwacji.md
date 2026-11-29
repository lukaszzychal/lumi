# 0002. Przechowywanie rezerwacji: CPT dla usług i pracowników, własne tabele dla rezerwacji

- Status: accepted
- Data: 2026-11-04

## Kontekst
Plugin ma gwarantować **brak podwójnych rezerwacji** i szybko liczyć wolne terminy (usługa ma czas trwania, pracownik grafik i przerwy). Właścicielka ma sama edytować usługi i pracowników w panelu. CPT (Custom Post Type) to własny rodzaj treści WordPressa przechowywany w tabelach wpisów i meta; dobry do edycji, słaby do zapytań zakresowych i unikalności.

## Decyzja
- **Usługi i pracownicy**: własne typy wpisów (CPT) z polami meta (czas, cena, kolejność; grafik i urlopy pracownika).
- **Rezerwacje**: własne tabele (migracja przez `dbDelta`): tabela rezerwacji (`start_at`, `end_at`, usługa, pracownik, dane klientki, status, token odwołania) oraz **tabela zajętości slotów** `(staff_id, slot_start)` z kluczem głównym. Rezerwacja wpisuje wszystkie swoje sloty (siatka 30 min) w **jednej transakcji**; kolizja klucza oznacza, że termin został zajęty przez kogoś innego i rezerwacja się nie udaje.
- Czas w bazie w UTC, logika i wyświetlanie w Europe/Warsaw.

## Konsekwencje
- Zyskujemy: twarda gwarancja unikalności na poziomie bazy (działa też przy równoległych żądaniach), szybkie zapytania o zajętość w zakresie dat, wygodna edycja usług w panelu.
- Tracimy: własna migracja schematu i dbałość o wersjonowanie tabel; rezerwacje nie są widoczne w standardowym eksporcie wpisów.
- Do zrobienia: test wyścigu (dwie równoległe rezerwacje tego samego slotu kończą się jedną), test zmiany czasu, sprzątanie slotów po odwołaniu wizyty.

## Rozważane alternatywy
1. Wszystko jako CPT i meta: najprostsze, ale wolne zapytania o dostępność i brak unikalności bez dodatkowej blokady.
2. Wszystko we własnych tabelach: pełna kontrola, ale tracimy edycję usług w panelu i integrację z WordPressem.
3. Blokada przez `GET_LOCK`/transient: kruche, zależne od środowiska, słabo testowalne.

