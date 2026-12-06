# Warianty strony sklepu (2026-11-30)

Wspólne: metafora „Karteczka od fryzjerki”, tokeny A1/A2, opakowania rysowane w SVG. Generator: `node build.mjs`. Podgląd przez serwer HTTP z katalogu głównego repo (fonty z motywu A2). Zrzuty: `*-mobile.png` (390×844), `*-desktop.png` (1440×900).

| Kryterium | A: jedna kartka | B: kartki na ladzie | C: dopiski na marginesie |
|---|---|---|---|
| Pierwszy ekran 390×844 | **cały zestaw po balayage, cena i przycisk** | zestaw i pasek z przyciskiem | nagłówek, 1 produkt i część drugiego, pasek z przyciskiem |
| Długość strony 390 px | **2681 px** | 2953 px | 3793 px (pokazuje tylko 2 z 5 wizyt) |
| Wybór wizyty | natywna lista w zdaniu „Jestem po …” | rozwijane kartki, wszystkie wizyty widoczne | zakładki przewijane w bok, część ukryta |
| Działa bez JavaScriptu | tylko pierwsza wizyta (w WordPressie: adres z parametrem) | **tak** (`details`) | tak (kotwice) |
| Wielkość produktów | mała w kartce, duża w siatce | jak A | **duża od razu** |
| axe (390 i 1440) | 0 | 0 | 0 |
| Przewijanie poziome 320/390/1440 | brak | brak | brak (zakładki przewijają się we własnym pasku) |
| Ryzyko | lewa kolumna na desktopie pusta pod nagłówkiem | podobne do FAQ, gdy kartki zamknięte | najbliżej zwykłej siatki sklepowej |

**Wybrany: A, opakowania SVG (2026-11-30).** Kartki z B wracają na szerokim ekranie jako lista pozostałych wizyt pod nagłówkiem (`../screens/01-sklep.html`). Najkrótsza droga do koszyka, metafora czytelna od pierwszego ekranu. Element B (działanie bez skryptu) wnosimy przez adres z parametrem wizyty.

Opakowania: rysowane SVG (jak w wariantach) zamiast zdjęć. Jedna rodzina kształtów, bez cudzych marek i licencji, ostre na każdym ekranie; minus: mniej „namacalne” niż zdjęcie.
