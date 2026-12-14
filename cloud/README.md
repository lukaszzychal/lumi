# Lumi Cloud (A5)

System dla sieci salonów fryzjerskich: kalendarz stylistek, klientki, magazyn w każdym salonie, raporty, abonament (Stripe w trybie testowym) i przypomnienia SMS (skrzynka demo). Jedna baza dla wielu sieci z izolacją danych. Dane i sieci są zmyślone.

Laravel 13, PHP 8.4, PostgreSQL 17, Redis, Inertia 3 + Vue 3 + TypeScript, Filament 5 (panel platformy), Pest, Playwright. Cel i zakres: [BRIEF.md](BRIEF.md), wygląd: [DESIGN.md](DESIGN.md), decyzje: [docs/adr/](docs/adr/), wdrożenie: [docs/DEPLOY.md](docs/DEPLOY.md), audyt: [docs/audit/](docs/audit/).

## Uruchomienie lokalne
Wymagania: Docker, PHP 8.4 z `pdo_pgsql`, Composer, Node 22.

```sh
cd cloud
make install        # composer, npm, lokalny plik środowiska, build frontu
make up             # app :8090, postgres :5433, redis :6380, mailpit :8028, kolejka i harmonogram
make migrate-seed   # dwie sieci demo (8 tygodni historii, 2 tygodnie naprzód) i 12 innych klientów platformy
```

- Aplikacja: http://localhost:8090 (przyciski „Właścicielka sieci”, „Kierowniczka salonu”, „Stylistka”, „Recepcja”)
- Panel platformy: http://localhost:8090/admin, `platforma@lumi-cloud.test` / `lumi-demo` (tylko odczyt)
- Maile: http://localhost:8028
- Skrzynka SMS: w aplikacji, menu „SMS” (recepcja, kierowniczka, właścicielka)
- Front z przeładowaniem: `make dev` (Vite na 127.0.0.1:5174)

## Kto czego używa
Lumi Cloud (etap A5) to system dla sieci salonów. Pozostałe etapy Studio Lumi to strona salonu (A1), rezerwacje online (A2) i sklep z kosmetykami (A3); tutaj ta sama marka działa jako sieć trzech salonów, a Lumi Cloud sprzedaje ten system także innym sieciom.

Hasło do wszystkich kont demo: `lumi-demo`. Na stronie logowania każde konto ma też przycisk „Wejdź jako”.

| Adres | Kto | Co tam robi | E-mail |
|---|---|---|---|
| `/logowanie` | Właścicielka sieci | Cała sieć: pulpit z wynikami, raporty i eksporty, salony, zespół, katalog usług i produktów, magazyn każdego salonu, abonament. | `wlascicielka@lumi-cloud.test` |
| `/logowanie` | Kierowniczka salonu | Swój salon (Mokotów): kalendarz i wizyty, klienci, zespół salonu, ceny usług, magazyn i progi niskiego stanu, SMS-y. | `kierowniczka@lumi-cloud.test` |
| `/logowanie` | Recepcja | Kalendarz salonu Mokotów: umawianie, zmiana i odwoływanie wizyt, klienci, skrzynka SMS. | `recepcja@lumi-cloud.test` |
| `/logowanie` | Stylistka | „Mój dzień”: własne wizyty z notatkami o klientkach, oznaczanie wizyt jako zakończonych albo nieobecności. | `stylistka@lumi-cloud.test` |
| `/admin` | Operator platformy | Firma, która sprzedaje Lumi Cloud: lista sieci salonów, abonamenty i przychody (MRR, ARR), okresy próbne i konwersja, rezygnacje, użycie planów. W demo tylko odczyt. | `platforma@lumi-cloud.test` |

Dokładne uprawnienia każdej roli: [docs/ROLES.md](docs/ROLES.md).

## Płatności testowe (Stripe, opcjonalnie)
Bez kluczy aplikacja działa normalnie: „Abonament” pokazuje plan, limity i ich wykorzystanie, a zmiana planu jest wyłączona. Żeby przetestować Checkout lokalnie (tylko tryb testowy; aplikacja odrzuca klucze `sk_live_`):

1. W panelu Stripe przełącz się na tryb testowy (Developers → API keys) i skopiuj klucz publiczny `pk_test_…` oraz tajny `sk_test_…`.
2. Wpisz je w `cloud/.env` edytorem: `STRIPE_KEY=pk_test_…` i `STRIPE_SECRET=sk_test_…` (plik nie trafia do gita).
3. `make stripe-prices` — zakłada (albo znajduje) trzy ceny miesięczne Start / Salon / Sieć w PLN, zapisuje ich identyfikatory do `.env` i restartuje aplikację. Wymaga `jq`.
4. W drugim terminalu: `stripe login` (raz), potem `make stripe-listen` — Stripe CLI przekazuje webhooki na `localhost:8090/stripe/webhook`, a jej sekret trafia do `.env`. Zostaw uruchomione.
5. Zaloguj się jako „Właścicielka sieci”, otwórz „Abonament”, kliknij „Opłać ten plan” (sieć demo jest na planie Sieć w okresie próbnym) i zapłać kartą `4242 4242 4242 4242` (dowolna przyszła data, dowolny CVC). Po powrocie subskrypcja jest aktywna po webhooku (odśwież stronę); inny plan zmienia już tę samą subskrypcję, a mniejszy jest dostępny, gdy salony i zespół mieszczą się w jego limitach. „Faktury i karta” otwiera portal klienta Stripe.

Na serwerze to samo robi `server/stripe-sandbox.sh` (docs/DEPLOY.md, krok 6).

## Testy i kontrole
```sh
make test     # Pest: unit, feature, współbieżność (baza lumi_cloud_test) + Vitest
make lint     # Pint, Larastan (poziom 6), vue-tsc
make e2e      # Playwright: przepływy każdej roli, desktop i telefon (resetuje dane demo)
make a11y     # axe przy 320, 390 i 1440 px
make crawl    # każda rola: wszystkie linki i przyciski bez 403/404/500 i błędów konsoli
make audit    # gitleaks, composer audit, npm audit
make down
```

## Struktura
- `app/Domain/` — czyste reguły (role, plany i limity, siatka rezerwacji, księga magazynu, SMS, CSV), bez frameworka
- `app/Features/` — przypadki użycia, kontrolery, polityki i żądania według funkcji (Calendar, Clients, Inventory, Reports, Messaging, Billing, …)
- `app/Tenancy/` — kontekst sieci, zasięg globalny, zapis tylko do własnej sieci
- `database/migrations/` — ograniczenia w bazie: klucze złożone z `tenant_id`, wykluczenie nakładających się wizyt, księga magazynu tylko do dopisywania
- `tests/` — `Unit`, `Feature` (w tym izolacja sieci i macierz ról), `Concurrency` (równoległe procesy), `e2e`
- `server/`, `docker-compose.server.yml` — stos na serwer demo
