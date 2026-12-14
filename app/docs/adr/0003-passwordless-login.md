# 0003. Logowanie bez hasła: kod z e-maila i sesja w ciasteczku

- Status: accepted (2026-12-10, koordynator za zgodą autora)
- Data: 2026-12-10

## Kontekst
Klientka umawia się w A2 tylko e-mailem i telefonem, bez konta. Konto A4 musi powstać bez hasła i bez ujawniania, czy dany adres jest klientką salonu.

## Opcje
1. **Jednorazowy 6-cyfrowy kod na e-mail, potem nieprzezroczysty token sesji w ciasteczku.**
2. Link logujący (magic link). Wygodny na tym samym urządzeniu, ale w zainstalowanej PWA na iOS link otwiera się w Safari, nie w aplikacji.
3. Konto WordPressa z hasłem. Kolejne hasło do zapamiętania i pełna maszyneria `wp-login`.

## Decyzja
Opcja 1.
- Kod: 6 cyfr z `random_int`, w bazie tylko HMAC-SHA256 z sekretem z `.env` (`LUMI_CLIENT_SECRET`), ważny 10 minut, najwyżej 5 prób; nowy kod unieważnia poprzedni.
- Limity: 5 próśb o kod na godzinę na adres e-mail i 20 na adres IP; 30 prób wpisania kodu na godzinę na IP.
- Ta sama odpowiedź (202, „Jeśli adres jest u nas, wysłaliśmy kod”) bez względu na to, czy adres istnieje. Kod dostaje każdy poprawny adres; konto powstaje dopiero po wpisaniu kodu, a historia to rezerwacje A2 z tym adresem (bez rozróżniania wielkości liter).
- Sesja: 256 bitów losowości w ciasteczku `lumi_client` (`HttpOnly`, `Secure` poza localhost, `SameSite=Lax`, ścieżka `/wp-json/lumi-client/`, więc nie trafia nawet do plików aplikacji ani reszty API), w bazie tylko SHA-256, ważna 30 dni, wylogowanie usuwa wiersz.
- Zmiany stanu (POST/DELETE) wymagają nagłówka `X-Lumi-Client: 1`: formularz z obcej strony nie ustawi własnego nagłówka bez zgody CORS, a `SameSite=Lax` i tak nie wysyła ciasteczka w żądaniach POST z innych stron.
- Rola właścicielki to osobne uprawnienie (`is_owner` w koncie), sprawdzane przez każdy punkt `/owner/*`. Każdy punkt klientki pracuje tylko na rezerwacjach z adresem z sesji (brak IDOR: numer wizyty z adresu jest zawsze filtrowany adresem konta).
- Demo: maile trafiają do wewnętrznego Mailpit, więc przy włączonej fladze `LUMI_CLIENT_DEMO` odpowiedź na prośbę o kod zawiera podgląd wysłanego maila, a ekran logowania ma przyciski „Wejdź jako klientka (demo)” i „Wejdź jako właścicielka (demo)” logujące na zasiane konta demo. Podgląd pokazuje tylko mail wywołany przez tę samą przeglądarkę (to samo działanie co w A2 `lumi_mail_preview`). Kod przez podgląd działa tylko dla adresów w domenach zarezerwowanych na przykłady (`example.com`, `example.net`, `example.org`, `*.example`, `*.invalid`, `*.test`, w tym konta demo `@lumi.example`); inny adres dostaje 422 z podpowiedzią (zmiana 2026-12-11, `EmailAddress::isReservedForExamples`).

## Konsekwencje
- Zyskujemy: brak haseł, brak enumeracji kont, sesja niedostępna dla JavaScriptu.
- Tracimy: przy włączonym demo każdy może zalogować się na dowolny adres z domen przykładowych (podgląd pokazuje kod). Pierwotne założenie „w demo wszystkie dane są fikcyjne” nie trzyma się, bo A4 dzieli bazę z publicznym demo A2, a odwiedzający wpisują tam prawdziwe adresy, imiona i telefony. Gdyby podgląd działał dla każdego adresu, każdy mógłby wejść na cudze rezerwacje (odczyt, odwołanie, eksport). Dlatego podgląd tylko dla domen przykładowych; w prawdziwym wdrożeniu flaga demo jest wyłączona. Limity w transientach nie są atomowe (jak w A2), do dema wystarczą.
