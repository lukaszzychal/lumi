# 0004. Magazyn jako księga ruchów (append-only) ze stanem nigdy poniżej zera

- Status: accepted (2026-12-10)
- Decyzja: koordynator za zgodą autora

## Kontekst
Każdy salon sieci ma własny stan produktów: dostawy z hurtowni, zużycie przy usługach (koloryzacja zużywa farbę i oksydant), sprzedaż detaliczna, przesunięcia między salonami i inwentaryzacja. Właścicielka chce wiedzieć, ile czego jest, ile było warte i kto co zmienił. Dwie recepcje mogą sprzedać ostatnią butelkę jednocześnie.

## Rozważane opcje
1. **Księga ruchów + tabela bieżących stanów aktualizowana w tej samej transakcji (wybrana).** Ruch (`stock_movements`) ma typ, zmianę, stan po ruchu, koszt jednostkowy, osobę i notatkę. Stan (`stock_levels`) to szybki odczyt i miejsce blokady wiersza. Historia jest pełna, a odczyt stanu tani.
2. **Tylko bieżący stan (UPDATE quantity).** Najprościej, ale brak historii i audytu; korekty nie da się odróżnić od sprzedaży.
3. **Tylko księga (stan = SUM).** Czysto, ale każdy odczyt i każde sprawdzenie „czy starczy” to agregacja; blokada wymaga blokady doradczej.

## Decyzja
Opcja 1, a reguły są w czystej klasie `StockLedger` (testy jednostkowe): dostawa dodaje, zużycie i sprzedaż odejmują i nie mogą zejść poniżej zera (`InsufficientStock`), inwentaryzacja ustawia stan policzony (różnica zapisana jako ruch, może zmniejszyć stan do zera, ale nie poniżej), przesunięcie to dwa ruchy w jednej transakcji. Próg niskiego stanu jest per salon i produkt; przekroczenie progu w dół wysyła powiadomienie (po zatwierdzeniu transakcji).

Ochrona w bazie:
- trigger blokuje `UPDATE` i `DELETE` na `stock_movements` (księga tylko dopisywana),
- `CHECK (quantity >= 0)` na stanach i `CHECK (balance_after >= 0)` na ruchach,
- częściowy indeks unikalny: zużycie dla danej wizyty i produktu zapisane najwyżej raz (ponowne zamknięcie wizyty nie zdejmie farby drugi raz).

Współbieżność: `Stockroom` tworzy wiersz stanu, jeśli go nie ma (`insertOrIgnore`), blokuje go `FOR UPDATE`, stosuje regułę i dopisuje ruch. Przesunięcie blokuje oba salony w stałej kolejności (po id), żeby nie było zakleszczeń. Test z 8 procesami sprzedającymi po 3 sztuki przy stanie 10: 3 sprzedaże przechodzą, 5 dostaje „za mało na stanie”, stan końcowy 1.

## Konsekwencje
- Zyskujemy: pełny audyt, wartość magazynu i zużycie w raportach z jednej tabeli, poprawność przy równoległych sprzedażach.
- Tracimy: dwa zapisy na każdy ruch; poprawki robi się nowym ruchem, nie edycją.
