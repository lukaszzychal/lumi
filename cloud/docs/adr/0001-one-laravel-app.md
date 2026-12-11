# 0001. Jedna aplikacja Laravel: Inertia + Vue dla salonów, Filament dla platformy

- Status: accepted (2026-12-10)
- Decyzja: koordynator za zgodą autora

## Kontekst
A5 to SaaS dla sieci salonów: gęsty back-office (kalendarz, magazyn, raporty) dla czterech ról, panel operatora platformy (sieci, plany, subskrypcje), maile, kolejki i harmonogram. Ma pokazać rekruterowi głębię inżynierską, a jednocześnie dać się utrzymać jednej osobie i zmieścić na współdzielonym serwerze demo (12 GB RAM, kilka innych projektów).

## Rozważane opcje
1. **Jedna aplikacja Laravel: Inertia 3 + Vue 3 + TypeScript dla sieci, Filament pod `/admin` dla platformy, Blade tylko w mailach (wybrana).** Jeden proces, jedna baza, wspólne modele i polityki. Inertia nie wymaga osobnego API i tokenów. Filament daje gotowe tabele i formularze tam, gdzie wygląd nie jest ważny. Koszt: dwa style UI w jednym repo, Filament ma własne zależności (Livewire, Alpine) i luźniejszy CSP.
2. **API Laravel + osobna SPA (Vue lub Next).** Czysty podział, ale dwa wdrożenia, CORS, tokeny, wersjonowanie API, podwójna walidacja. Za dużo jak na MVP bez klientów mobilnych.
3. **Wszystko w Filament.** Najszybciej, ale kalendarz ze stylistkami w kolumnach, „mój dzień” na telefonie i własny design system Lumi byłyby walką z frameworkiem. Słabo pokazuje umiejętności frontendowe.
4. **Livewire w całej aplikacji.** Bez TypeScriptu i bez testów komponentów w Vitest; brief wymaga Vue 3 + TS.

## Decyzja
Opcja 1. Laravel 13, PHP 8.4, Inertia 3 (`inertiajs/inertia-laravel` 3.8, `@inertiajs/vue3` 3.11), Vue 3.5, TypeScript w trybie strict, Vite. Filament 5 jako panel platformy (`/admin`): sieci, plan i okres próbny, podgląd subskrypcji; impersonacja wyłączona. Pest 4, Larastan poziom 6, Pint.

Kod domenowy w `app/Domain/<Moduł>` (czyste PHP, bez frameworka, pilnowane testem architektury), przypadki użycia i kontrolery w `app/Features/<Moduł>` (pakiety według funkcji, nie według warstw), modele w `app/Models`, wielodostępność w `app/Tenancy`.

## Odstępstwo od briefu
Brief mówił o Inertia 2. W dniu budowy aktualną stabilną wersją była Inertia 3 (serwer i klient), więc użyta jest 3. API, z którego korzystamy (`Inertia::render`, `useForm`, `Link`, `router`), jest takie samo.

## Konsekwencje
- Zyskujemy: jeden obraz Docker dla web, kolejki i harmonogramu; polityki i reguły domenowe w jednym miejscu dla obu paneli.
- Tracimy: Filament wymaga osobnego CSP z `unsafe-inline`/`unsafe-eval` (ograniczony do `/admin`).
- Do pilnowania: Filament nie może omijać polityk (`strictAuthorization`), panel działa w trybie „system” wielodostępności (ADR 0002).
