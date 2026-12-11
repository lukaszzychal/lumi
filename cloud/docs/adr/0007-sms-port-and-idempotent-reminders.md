# 0007. SMS przez port z bramką sandbox; przypomnienia idempotentne w kolejce

- Status: accepted (2026-12-10)
- Decyzja: koordynator za zgodą autora

## Kontekst
Salony wysyłają przypomnienia o wizycie dzień wcześniej. W demo nic nie może wyjść na prawdziwy numer, a mimo to ma być widać, co i komu by poszło, z licznikiem limitu planu. Harmonogram i kolejka mogą zadziałać dwa razy (restart workera, dwa harmonogramy, ponowienie po błędzie).

## Rozważane opcje
1. **Port `SmsGateway` w domenie, adapter `SandboxSmsGateway` (zapis do skrzynki w bazie) i wyłączony adapter `SmsApiGateway` wybierany zmienną `SMS_GATEWAY` (wybrana).** Dostawcę zmienia się konfiguracją; testy i demo nie dotykają sieci.
2. **Notyfikacje Laravel z kanałem SMS z pakietu.** Mniej kodu, ale zależność od pakietu dostawcy i trudniej pokazać skrzynkę demo.
3. **Tylko log.** Najprościej, ale nic nie widać w UI.

## Decyzja
Opcja 1. Ekran „Skrzynka SMS (demo)” pokazuje wiadomości sieci (numery zamaskowane, liczba części SMS, status) i zużycie limitu miesiąca. `SmsApiGateway` jest zaślepką, która rzuca `SmsGatewayUnavailable`, dopóki ktoś nie podłączy prawdziwego API (świadomie: brak konta i umowy).

Przypomnienia:
- Harmonogram co 5 minut uruchamia `QueueDueReminders` (`withoutOverlapping`). Polityka (`ReminderPolicy`, czyste PHP): 24 h przed wizytą, nie później niż 3 h przed, tylko wizyty „umówione” z numerem telefonu.
- **Claim przed wysyłką:** warunkowy `UPDATE appointments SET reminder_claimed_at = now() WHERE id = ? AND reminder_claimed_at IS NULL`. Tylko proces, który zmienił wiersz, wrzuca zadanie do kolejki (Redis).
- Zadanie `SendAppointmentReminder` sprawdza, czy SMS już istnieje, a częściowy indeks unikalny `sms_messages_one_reminder` łapie ostatni wyścig (`UniqueConstraintViolation` = już wysłane, bez błędu).
- Limit planu liczony pod blokadą wiersza sieci; po przekroczeniu wiadomość zostaje w skrzynce ze statusem `over_limit` i nie idzie do bramki.
- Przeniesienie wizyty kasuje `reminder_claimed_at`, więc nowy termin dostanie nowe przypomnienie.

Maile (potwierdzenie wizyty, niski stan, gotowy eksport) to szablony Blade w barwach Lumi; lokalnie i na serwerze trafiają do Mailpit.

## Konsekwencje
- Zyskujemy: brak podwójnych SMS-ów przy powtórzeniach, wymienny dostawca, czytelną skrzynkę demo.
- Tracimy: przypomnienia mają opóźnienie do 5 minut (akceptowalne przy 24 h wyprzedzenia).
