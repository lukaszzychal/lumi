# 0002. Koszyk i kasa: bloki WooCommerce z własnym blokiem paczkomatu

- Status: accepted (2026-12-02, "Makiety i ADR OK")
- Data: 2026-11-30

## Kontekst
Kasa ma działać z BLIK i kartą, z klawiatury i na telefonie. Trzeba dodać wybór paczkomatu i wygląd „kartki”.

## Decyzja
Standardowe bloki Cart i Checkout (Store API) ze stylami motywu oraz jeden własny blok wewnętrzny wyboru punktu. Punkt trafia do zamówienia przez rozszerzenie Store API i jest sprawdzany na serwerze. Kwoty liczy tylko WooCommerce. Strona sklepu i karta produktu bez tych skryptów (Interactivity API, renderowane na serwerze, wybór wizyty także przez adres `?wizyta=`).

## Konsekwencje
- Zyskujemy: utrzymywaną ścieżkę płatności, obsługę w wtyczce Stripe, aktualizacje bez przepisywania kasy.
- Tracimy: dużo JavaScriptu w kasie (mierzona osobno), mniejszą kontrolę nad znacznikami niż w makiecie.
- Do sprawdzenia w plasterku 1: czy układ i dostępność z makiet da się osiągnąć stylami bloków.

## Rozważane alternatywy
1. Klasyczna kasa (shortcode): lżejsza i prostsza w szablonach, ale starsza ścieżka rozwoju.
2. Własna kasa na Store API: pełna kontrola, ale sami utrzymujemy płatności i błędy; za drogo na ten etap.
