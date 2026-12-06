# 0005. Paczkomaty: własne pośrednictwo do publicznego API z zapasem

- Status: accepted (2026-12-02, "Makiety i ADR OK")
- Data: 2026-11-30

## Kontekst
Klientka wybiera punkt po kodzie pocztowym lub numerze. Widżet InPost wymaga tokena, publiczne API punktów odpowiedziało bez niego (sprawdzone 2026-11-30), ale dokumentacja nie gwarantuje tego dostępu.

## Decyzja
Endpoint `lumi-shop/v1/points` pyta API po stronie serwera (limit czasu 3 s, pamięć podręczna 24 h, limit zapytań na adres). Przy awarii używa dołączonej małej listy punktów oznaczonych jako przykładowe. Przy składaniu zamówienia serwer sprawdza, że punkt istnieje. Bez mapy: lista z adresem i godzinami. Przesyłki nie są nadawane.

## Konsekwencje
- Zyskujemy: brak konta i tokena, brak zewnętrznych skryptów u klientki, działanie mimo awarii.
- Tracimy: brak mapy; dane mogą być starsze o dobę.
- Do sprawdzenia: warunki użycia API i sposób szukania po kodzie pocztowym.

## Rozważane alternatywy
1. Geowidget InPost: mapa, ale token i obce skrypty w kasie.
2. Oficjalna wtyczka InPost: gotowa, wymaga konta i nie pokazuje własnej pracy.
3. Tylko stała lista: najprościej, ale nieprawdziwe punkty.
