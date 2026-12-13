# Lumi Klientka (A4)

Aplikacja dla klientek Studio Lumi (PWA w Nuxt) i wtyczka WordPressa `lumi-client` w instalacji A2. Szczegóły: [BRIEF.md](BRIEF.md), [DESIGN.md](DESIGN.md), decyzje w [docs/adr/](docs/adr/), wdrożenie w [docs/DEPLOY.md](docs/DEPLOY.md).

## Lokalnie

```sh
make env up install   # WordPress A2 + wtyczka, panel salonu A2 (budowany, gdy się zmienił), dane demo
make build preview    # aplikacja: http://localhost:3005 (albo make dev: http://localhost:3004)
```

| Co | Adres | Logowanie |
|---|---|---|
| Aplikacja | http://localhost:3005 | przyciski demo albo kod dla `klientka@lumi.example` / `wlascicielka@lumi.example` (kod widać na ekranie) |
| Panel salonu (A2) | http://localhost:8082/wp-login.php | `demo` / `lumi-demo` (panel rezerwacji) albo `lumi_admin` / `lumi-admin-local-only` (pełny admin) |
| Poczta testowa | http://localhost:8027 | bez logowania |

Hasła są tylko lokalne. `make demo-data` przywraca konta i dane demo, `make test e2e a11y` uruchamia testy, `make down` zatrzymuje stos.
