# 0004. Bez Timber/Twig: motyw blokowy FSE i zwykłe szablony PHP dla maili

- Status: accepted
- Data: 2026-11-04

## Kontekst
Plan dopuszczał Timber/Twig opcjonalnie. Motyw ma być **blokowy (FSE)**: szablony HTML i `theme.json`, edytowalne w edytorze witryny przez właścicielkę. Timber to biblioteka do klasycznych motywów z szablonami Twig; nie znaleziono potwierdzenia jego obsługi motywów blokowych (informacja ogólna, do sprawdzenia w dokumentacji Timber).

## Decyzja
**Nie używamy Timber.** Strona: motyw blokowy (szablony i wzorce bloków, `theme.json` z tokenami z A1). Maile i widoki pluginu: zwykłe szablony PHP z escapowaniem.

## Konsekwencje
- Zyskujemy: jedna mniej zależność, pełna zgodność z edytorem witryny, prostsze utrzymanie.
- Tracimy: Twig nie pojawi się w tym projekcie (pokażemy go w innym, np. Symfony/Craft).
- Do zrobienia: szablony maili w osobnym katalogu pluginu z testem renderowania.

## Rozważane alternatywy
1. Timber z klasycznym motywem: dobra separacja widoków, ale traci edycję w edytorze witryny, sprzeczne z wymaganiem (właścicielka edytuje sama).
2. Timber obok motywu blokowego: nie zweryfikowano, ryzyko niezgodności.

