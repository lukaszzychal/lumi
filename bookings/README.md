# Studio Lumi: Rezerwacje (WordPress)

> Demo projektu A2 z portfolio „Od wizytówki do SaaS”. Dane i marka są fikcyjne.

![CI](https://img.shields.io/badge/CI-pending-lightgrey)

## Cel
Salon zatrudnia 3 osoby i ma dość umówień przez telefon. Etap 2 ścieżki „od wizytówki do SaaS”: motyw blokowy w barwach marki (właścicielka sama edytuje cennik i galerię) oraz własny plugin rezerwacji: usługa → pracownik → wolny termin → dane klienta, bez podwójnych rezerwacji.

## Live demo
- Adres: `https://lumi-rezerwacje.lukaszzychal.dev` (jeszcze niewdrożone)
- Konto demo: do ustalenia (konto demo z seedera) (dane z seedera)

## Stack
WordPress (motyw blokowy FSE) + własny plugin rezerwacji (PHP 8.4, PHPUnit, REST API); kalendarz w Vue jako blok Gutenberga (opcjonalnie Timber/Twig); lokalnie Docker Compose (WordPress + MariaDB + WP-CLI); hosting demo do ustalenia w ADR; adres docelowy `lumi-rezerwacje.lukaszzychal.dev` (zasady: Portfolio360 `docs/DOMAINS-AND-LINKING.md`)

## Architektura
```mermaid
flowchart LR
  A[Użytkownik] --> B[Aplikacja] --> C[(Baza)]
```

## Uruchomienie (lokalnie, Docker)
Wymaga Dockera. Domyślne wartości testowe działają bez żadnej konfiguracji; własne ustawienia: skopiuj `.env.example` do pliku `.env` (nie trafia do repozytorium).
```bash
make up          # WordPress (PHP 8.4) + MariaDB + Mailpit
make wp-install  # instalacja, język PL, strefa Europe/Warsaw, noindex, aktywacja wtyczki
```
- Strona: http://localhost:8080, panel: http://localhost:8080/wp-admin (użytkownik i hasło testowe z `.env.example`)
- Podgląd maili: http://localhost:8025 (Mailpit; nic nie wychodzi na zewnątrz)
- WP-CLI: `make wp ARGS="plugin list"`, logi: `make logs`, od zera: `make reset`
- Testy modułu domenowego: `make test` (PHPUnit w `plugins/lumi-booking`)
- Środowisko jest tylko lokalne (porty na `127.0.0.1`). Hosting dema: ADR 0001.

## Jakość
Lighthouse ≥ 95, WCAG AA, nagłówki A/A+; wyniki w `docs/audit/`. Decyzje: `docs/adr/`.

## Zrzuty i wideo
(po wdrożeniu)

## Licencja
Zobacz `LICENSE`.
