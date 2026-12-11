# 0002. Wielodostępność: jedna baza, `tenant_id`, zasięg globalny i klucze złożone; RLS odłożone

- Status: accepted (2026-12-10)
- Decyzja: koordynator za zgodą autora

## Kontekst
Każda sieć salonów (tenant) widzi tylko swoje salony, ludzi, klientów, wizyty, magazyn, SMS-y i raporty. Wyciek danych między sieciami to najgorszy możliwy błąd SaaS. Demo ma dwie sieci („Studio Lumi” i „Fryzjernia Pod Lipą”), żeby izolację dało się pokazać.

## Rozważane opcje
1. **Jedna baza PostgreSQL, kolumna `tenant_id` w każdej tabeli sieci, trait `BelongsToTenant` z globalnym zasięgiem, tenant z zalogowanej osoby (wybrana).** Najprostsze wdrożenie i migracje, jedna pula połączeń. Ryzyko: zapomniany `where`. Ograniczamy je trzema warstwami (niżej).
2. **Schemat PostgreSQL na sieć.** Mocniejsza izolacja, ale migracje N razy, pula połączeń per schemat, trudniejsze raporty platformy. Za drogo dla demo.
3. **Baza na sieć.** Jak wyżej, jeszcze więcej zasobów; sensowne dopiero przy wymaganiach prawnych klienta.
4. **Subdomena na sieć (`lumi.cloud…`).** Wymaga certyfikatu wildcard i DNS; tenant z użytkownika wystarczy, bo jedna osoba należy do jednej sieci.

## Decyzja
Opcja 1, z obroną w głąb:
- **Aplikacja:** `TenantContext` (singleton na żądanie) ustawiany przez middleware `ScopeToTenant` z zalogowanej osoby, zanim zadziała wiązanie modeli z trasy, więc cudze id daje 404. `TenantScope` filtruje każde zapytanie; bez ustawionej sieci i poza trybem „system” zwraca pusty wynik (fail-closed), a nie wszystko. `BelongsToTenant` uzupełnia `tenant_id` przy zapisie i rzuca wyjątek przy próbie zapisu do innej sieci. Zadania w kolejce niosą `tenant_id` i jawną flagę trybu „system” w ładunku i przywracają kontekst w workerze; zadanie bez jednego i drugiego działa z pustym kontekstem i nie widzi danych żadnej sieci.
- **Baza:** złożone klucze obce `(tenant_id, x_id)` → `(tenant_id, id)` i unikalne `(tenant_id, id)` w tabelach nadrzędnych. Wizyta nie może wskazać klientki, salonu ani stylistki z innej sieci nawet przy błędzie w kodzie. Unikalne indeksy biznesowe (np. SKU, e-mail klientki) zawierają `tenant_id`.
- **Testy:** `tests/Feature/Tenancy` sprawdza zasięg dla każdego modelu i każdą trasę z parametrem: osoba z sieci A dostaje 404 dla id z sieci B (`RouteIsolationTest` przechodzi po liście tras, więc nowa trasa bez testu nie przejdzie niezauważona).

## RLS (Row Level Security)
Rozważone jako druga bariera w bazie. Odłożone: wymaga ustawiania `SET app.tenant_id` na każdym połączeniu (także w kolejce, harmonogramie, seederach i Filament), osobnej roli bazy dla migracji i polityk dla trybu platformy. Przy jednym procesie PHP na żądanie to wykonalne, ale dokłada złożoności w każdym miejscu, w którym dziś wystarcza `TenantContext`, a klucze złożone już blokują najgroźniejszy błąd (powiązanie rekordów dwóch sieci). Zapisane w BRIEF jako „później”.

## Konsekwencje
- Zyskujemy: proste migracje i raporty platformy, izolację sprawdzaną testami i ograniczeniami bazy.
- Tracimy: zapytania surowe (`DB::table`) omijają zasięg; w kodzie aplikacji używamy ich tylko w raportach, zawsze z jawnym `tenant_id` i listą widocznych salonów.
- Tryb „system” (bez filtra) mają tylko: seedery, reset demo, panel platformy, harmonogram przypomnień i zadania wrzucone do kolejki z jawnie włączonym trybem „system” (flaga `lumi_system` w ładunku). Do 2026-12-12 zadanie bez sieci w ładunku dostawało tryb „system” domyślnie; po przeglądzie kodu to zmienione, bo zapomniany kontekst ma dawać pusty wynik, a nie dostęp do wszystkich sieci.
