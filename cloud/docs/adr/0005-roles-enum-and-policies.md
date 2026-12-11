# 0005. Role jako własny enum i polityki Laravel, bez spatie/laravel-permission

- Status: accepted (2026-12-10)
- Decyzja: koordynator za zgodą autora

## Kontekst
Cztery role o stałym znaczeniu: właścicielka (cała sieć), kierowniczka (jeden salon), stylistka (własny kalendarz), recepcja (kalendarz i klienci jednego salonu). Uprawnienie zależy prawie zawsze od roli **i** salonu (kierowniczka Mokotowa nie zmienia stanów Pragi), więc sama lista uprawnień nie wystarcza.

## Rozważane opcje
1. **Enum `Role` w domenie + polityki Laravel (wybrana).** Rola to kolumna `users.role` z `CHECK`. Enum ma pytania domenowe (`isChainWide`, `managesStock`, `seesReports`, `takesAppointments`, `managesFrontDesk`), polityki łączą je z salonem zasobu. Zero dodatkowych tabel, wszystko w kodzie i w testach.
2. **spatie/laravel-permission.** Dobre, gdy klient sam definiuje role i uprawnienia w panelu. Tu role są stałe; dochodzą 4 tabele, cache uprawnień, a sprawdzenie salonu i tak musiałoby być w politykach.
3. **Bramki (Gate) bez polityk.** Mniej plików, ale logika rozproszona po `AppServiceProvider` i trudniejsza do przetestowania macierzą.

## Decyzja
Opcja 1. Polityki dla każdego zasobu (`AppointmentPolicy`, `ClientPolicy`, `StockPolicy`, `ServicePolicy`, `TeamPolicy`, `SalonPolicy`, `TenantPolicy` w Filament) i bramki dla ekranów bez modelu (`view-reports`, `download-export`, `view-sms-outbox`, `manage-billing`). Każda akcja kontrolera wywołuje `Gate::authorize` albo `authorize` w FormRequest. `tests/Feature/Access/RoleMatrixTest` sprawdza macierz rola × akcja × „swój/cudzy salon”.

Kolejność (ustalona po przeglądzie kodu, 2026-12-12): uprawnienie sprawdzamy, zanim zadziała walidacja, żeby formularz nie zdradzał danych komuś, kto nie ma prawa go wysłać (np. czy dany e-mail ma konto). `authorize()` w FormRequest, a bez FormRequest pierwsze `Gate::authorize` w akcji, sprawdza to, co wiadomo przed walidacją: model z trasy albo ogólne prawo roli. Reguły zależne od danych z formularza (wybrany salon, nowa rola) sprawdzamy w kontrolerze zaraz po walidacji albo w klasie domenowej (`TeamRoster`), która zgłasza błąd pola. Bez sprawdzania ról wprost w kontrolerach (`abort_unless($user->role…)`). Menu powstaje z tych samych uprawnień (`App\Http\Navigation`), więc nie pokazuje linków, których rola nie otworzy. Wspólna reguła „właścicielka albo kierowniczka” to `Role::runsSalon()`.

Ograniczenia demo są w politykach, nie w UI: nikt nie usuwa sieci, konta demo nie zmieniają haseł, demo super-admin platformy tylko czyta.

## Konsekwencje
- Zyskujemy: czytelne reguły w jednym miejscu, test macierzy, brak zależności.
- Tracimy: nowa rola wymaga zmiany kodu (świadomie: rola zmienia też ekrany).
