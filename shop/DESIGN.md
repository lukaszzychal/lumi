# DESIGN: Studio Lumi: Sklep (A3)

Baza: `../bookings/DESIGN.md` (tokeny, zakazy, mobile-first, dostępność obowiązują bez zmian). Kierunek układu: `docs/variants/README.md`.

## Kierunek
- Metafora: „Karteczka od fryzjerki: to, co po wizycie dostajesz na kartce z dopiskiem, jak używać”.
- Jeden odważny element: kartka z listą „nazwa, jak używać, cena”. Reszta strony spokojna.

## Tokeny dodane do A2
- Papier kartki `#FFFDFC`, tło strony sklepu `#FFEAE1` (surface-mid). Pozostałe kolory z A2.
- Display `clamp(2.75rem, 1.2rem + 6.6vw, 6rem)`, interlinia 0,98, odstęp -0,025em; tekst 16 px.
- Kartka: promień 2 px, jeden miękki cień. Przyciski i tła produktów: 4 px.

## Komponenty
- **Wiersz kartki**: miniatura, nazwa (serif), jedno zdanie o użyciu, cena i pojemność. Ceny w kolumnie po prawej.
- **Suma zestawu**: cena serifem, przekreślona suma osobno, przycisk 48 px; na dole kartki, przyklejona do okna przy przewijaniu.
- **Opakowania**: SVG z jednego generatora (pompka, tubka, słoik, zakraplacz, atomizer), etykieta krojami marki, `aria-hidden`.
- **Cena promocyjna**: pod nią „Najniższa cena z 30 dni: …”.
- **Karta podarunkowa**: sekcja na ciemnym brązie.

## Ruch
Jedno podkreślenie nazw (700 ms, `cubic-bezier(.22,.7,.2,1)`) po dodaniu zestawu do koszyka; potwierdzenie zawsze także tekstem (`role="status"`). Przy `prefers-reduced-motion` bez ruchu.

## Zakazy ponad A2
Bez gwiazdek, liczników „zostały 2 sztuki”, odliczania, wyskakujących okien i karuzel. Bez pisma udającego odręczne.
