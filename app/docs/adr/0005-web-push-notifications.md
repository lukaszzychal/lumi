# 0005. Powiadomienia: Web Push (VAPID)

- Status: accepted (2026-12-10, koordynator za zgodą autora)
- Data: 2026-12-10

## Kontekst
Klientka ma dostać przypomnienie o wizycie na telefon. A2 już wysyła przypomnienie mailem dzień wcześniej (`ReminderPolicy`, zadanie co godzinę).

## Opcje
1. **Standard Web Push z kluczami VAPID (biblioteka `minishlink/web-push`), wysyłka z zaczepu A2 `lumi_booking_reminded`.**
2. Firebase Cloud Messaging. Zewnętrzne konto i SDK, dane przez Google, niepotrzebne dla PWA.
3. SMS. Koszt i zewnętrzny dostawca, w demo nic nie może wyjść na zewnątrz.

## Decyzja
Opcja 1.
- Klucze VAPID tylko z `.env` (`LUMI_VAPID_PUBLIC_KEY`, `LUMI_VAPID_PRIVATE_KEY`, `LUMI_VAPID_SUBJECT`), nigdy w kodzie; skrypt `app/server/make-env.sh` je generuje.
- Termin przypomnienia jest ten sam co w mailu A2: A2 po wysłanym przypomnieniu wywołuje akcję `lumi_booking_reminded`, A4 wysyła push na urządzenia konta z tym adresem, jeśli klientka włączyła przypomnienia. Jedno zadanie, jedna reguła czasu.
- Przycisk „Wyślij powiadomienie testowe” (limit 5 na godzinę na konto).
- Ustawienia: przypomnienia o wizycie (wł./wył.). Powiadomienie o punktach po wizycie było w pierwszej wersji tylko przełącznikiem bez wysyłki; usunięte (YAGNI), wróci, gdy będzie potrzebne. Subskrypcja zapisana z kontem; wygasła (HTTP 404/410) jest usuwana.
- Gdy przeglądarka nie obsługuje Push: komunikat zamiast przycisku. Na iPhonie push działa tylko w aplikacji dodanej do ekranu początkowego (iOS 16.4+), co ekran mówi wprost.

## Konsekwencje
- Zyskujemy: bez zewnętrznych kont, ta sama reguła czasu co mail.
- Tracimy: dostarczenie zależy od usług push przeglądarek (Google, Mozilla, Apple), czyli push jako jedyna rzecz w demo wychodzi poza serwer; treść jest szyfrowana (RFC 8291) i nie zawiera danych osobowych poza nazwą usługi i godziną.
