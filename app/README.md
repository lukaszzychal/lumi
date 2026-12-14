# Lumi Klientka (A4)

Aplikacja dla klientek Studio Lumi (PWA w Nuxt) i wtyczka WordPressa `lumi-client` w instalacji A2. Szczegóły: [BRIEF.md](BRIEF.md), [DESIGN.md](DESIGN.md), decyzje w [docs/adr/](docs/adr/), wdrożenie w [docs/DEPLOY.md](docs/DEPLOY.md).

## Kto czego używa

Są dwa osobne miejsca do logowania, dla dwóch różnych grup.

- **Aplikacja Lumi Klientka** jest dla klientek salonu: najbliższa wizyta, historia, punkty, powiadomienia, umawianie. Logowanie bez hasła: adres e-mail, na który przychodzi 6-cyfrowy kod. Właścicielka loguje się tu tak samo i ma dodatkowo zakładkę „Statystyki”. Pracownicy salonu nie mają w aplikacji konta.
- **Panel salonu** (WordPress z etapu A2) jest dla pracowników: kalendarz wizyt na dziś, według osób i na tydzień. Logowanie loginem i hasłem.
- **Wizyta umówiona w aplikacji** przechodzi przez te same reguły rezerwacji co strona A2 i trafia do tej samej bazy, więc od razu widać ją w panelu salonu. Potwierdzenie idzie mailem. Wizyty umówione na stronie A2 pojawiają się w aplikacji, gdy klientka zaloguje się tym samym adresem.

**Konta demo.** Kod logowania wysyłamy tylko na adresy testowe: `klientka@lumi.example`, `wlascicielka@lumi.example` albo dowolny adres w domenie `example.com`. W demo maile nie wychodzą na zewnątrz, więc aplikacja pokazuje kod na ekranie. Gdyby przyjmowała prawdziwe adresy, każdy mógłby zobaczyć cudze wizyty umówione w A2 (ADR 0003). Szybciej jest przyciskami „Wejdź jako klientka (demo)” i „Wejdź jako właścicielka (demo)”.

| Kto | Lokalnie | Na serwerze demo | Logowanie |
|---|---|---|---|
| Klientka, właścicielka (statystyki) | http://localhost:3005 | https://lumi-aplikacja.lukaszzychal.dev | kod z e-maila albo przyciski demo |
| Pracownicy salonu: panel A2 | http://localhost:8082/wp-login.php | https://lumi-rezerwacje.lukaszzychal.dev/wp-login.php | `demo` / `lumi-demo` (panel wizyt); lokalnie także `lumi_admin` / `lumi-admin-local-only` (pełny admin) |
| Poczta testowa: tu trafiają kody i potwierdzenia | http://localhost:8027 | niedostępna publicznie | bez logowania |

## Lokalnie

```sh
make env up install   # WordPress A2 + wtyczka, panel salonu A2 (budowany, gdy się zmienił), dane demo
make build preview    # aplikacja: http://localhost:3005 (albo make dev: http://localhost:3004)
```

Adresy i konta: tabela wyżej.

Hasło `lumi_admin` działa tylko lokalnie. `make demo-data` przywraca konta i dane demo, `make test e2e a11y` uruchamia testy, `make down` zatrzymuje stos.
