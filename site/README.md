# Studio Lumi: Wizytówka v2 (wariant 3 ze Stitcha)

> Demo projektu A1 v2 z portfolio „Od wizytówki do SaaS”. Dane i marka są fikcyjne.

![CI](https://img.shields.io/badge/CI-pending-lightgrey) ![lang](https://img.shields.io/badge/lang-PL%20%7C%20EN-9e4f2a)

## Cel
Etap 1 ścieżki „Od wizytówki do SaaS” na gotowym designie ze Stitcha (wariant 3 „witty editorial”): one-pager fikcyjnego salonu fryzjerskiego, PL/EN.

## Live demo
- Adres: do ustalenia
- Konto demo: brak (strona statyczna) (dane z seedera)

## Stack
Astro 7 + Tailwind CSS v4 + TypeScript, dwujęzyczne PL (domyślnie) / EN (Astro i18n), obrazy AVIF/WebP (`astro:assets`), fonty lokalne (Fontsource), hosting Cloudflare Pages (mobile-first)

## Architektura
```mermaid
flowchart LR
  A[Użytkownik] --> B[Aplikacja] --> C[(Baza)]
```

## Uruchomienie
```bash
cp .env.example .env
make up
```

## Jakość
Lighthouse ≥ 95, WCAG AA, nagłówki A/A+; wyniki w `docs/audit/`. Decyzje: `docs/adr/`.

## Zrzuty i wideo
po wdrożeniu

## Licencja
Zobacz `LICENSE`.
