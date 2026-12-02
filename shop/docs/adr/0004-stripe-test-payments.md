# 0004. Płatności: oficjalna wtyczka Stripe, wyłącznie tryb testowy

- Status: accepted (2026-12-02, "Makiety i ADR OK")
- Data: 2026-11-30

## Kontekst
Potrzebne: karta, BLIK i Przelewy24 bez prawdziwych pieniędzy. Sandbox Stripe jest wspólny z innymi demami, a nocny reset powtarza numery zamówień.

## Decyzja
WooCommerce Stripe Gateway w przypiętej wersji. `lumi-shop` wyłącza bramkę, gdy tryb testowy jest wyłączony lub klucz nie zaczyna się od `pk_test_`/`sk_test_`/`rk_test_`. Klucze tylko w `.env` serwera. Zamówienia mają losowy przedrostek instalacji w metadanych; zdarzenie bez zgodnego zamówienia jest odrzucane bez skutku. Realizacja (wydanie karty, maile) wisi na przejściu zamówienia w stan „opłacone” i jest idempotentna.

## Konsekwencje
- Zyskujemy: BLIK i karta bez własnej integracji, strona płatności utrzymywana przez dostawcę.
- Tracimy: zależność od wtyczki; Przelewy24 idzie przez Stripe, nie przez osobną umowę.
- Do sprawdzenia w plasterku 1: dostępność P24 w sandboxie, działanie webhooka wtyczki na wspólnym koncie, spóźnione zdarzenia po resecie.

## Rozważane alternatywy
1. Wtyczka Przelewy24 z ich sandboxem: osobne konto, dłuższy start.
2. Własna integracja Stripe Checkout: pełna kontrola, ale powtarza to, co daje wtyczka.
3. Atrapa płatności: bez zależności, ale nie pokazuje webhooków.
