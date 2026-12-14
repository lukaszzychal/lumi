# 0006. Abonament: plany z limitami w domenie, Stripe przez Cashier tylko w trybie testowym

- Status: accepted (2026-12-10)
- Decyzja: koordynator za zgodą autora

## Kontekst
SaaS musi pokazać model przychodu: plany Start / Salon / Sieć z limitami (liczba salonów, osób w zespole, SMS-ów miesięcznie), zakup i zmianę planu, fakturowanie. To demo: żadnych prawdziwych płatności, a aplikacja ma działać także bez kluczy (lokalnie, w CI, u rekrutera).

## Rozważane opcje
1. **Laravel Cashier (Stripe Billing): Checkout, portal klienta, webhook (wybrana).** Gotowe subskrypcje, faktury, zmiana planu i anulowanie w portalu Stripe. Mało własnego kodu płatności.
2. **Własna integracja z Stripe API.** Pełna kontrola, ale dużo kodu, który Cashier już ma przetestowany.
3. **Same plany bez bramki.** Najprościej, ale nie pokazuje integracji płatności i webhooków.

## Decyzja
Opcja 1, z twardymi zabezpieczeniami:
- **Limity w domenie:** `Plan` i `PlanLimits` (czyste PHP). `PlanAllowance` sprawdza je przed dodaniem salonu lub osoby, a `SmsOutbox` przed wysłaniem SMS-a (licznik miesięczny pod blokadą wiersza sieci). Plan sieci jest zapisany w `tenants.plan`, więc limity działają bez Stripe.
- **Tylko tryb testowy:** `StripeKeyGuard` przyjmuje wyłącznie klucze `sk_test_`/`pk_test_`/`rk_test_`. Klucz live wyłącza Checkout i portal, a webhook odpowiada 403. Klucze i ceny tylko ze zmiennych środowiska.
- **Brak kluczy:** ekran „Abonament” pokazuje plan, limity, zużycie i komunikat „Sandbox płatności nie jest skonfigurowany” (`StripeSandboxState`) zamiast przycisków płatności. Konta demo mają plan Sieć w okresie próbnym.
- **Webhook:** `/stripe/webhook`, kontroler rozszerza webhook Cashiera, podpis zawsze weryfikowany (bez sekretu: 403). Po zdarzeniu subskrypcji plan sieci jest ustawiany z ceny (`STRIPE_PRICE_*`). Trasy Cashiera są wyłączone, klientem Stripe jest `Tenant`, nie `User`.
- **Uprawnienie:** zarządza tylko właścicielka (`manage-billing`).

## Konsekwencje
- Zyskujemy: realny przepływ Checkout → webhook → zmiana planu w trybie testowym, limity działające zawsze.
- Tracimy: zależność od struktury tabel Cashiera (`subscriptions`, `subscription_items`), dopasowanych do `Tenant`.
- Na serwerze: ceny i endpoint webhooka zakłada skrypt `server/stripe-sandbox.sh` (docs/DEPLOY.md).
