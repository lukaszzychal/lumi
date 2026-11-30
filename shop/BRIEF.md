# Brief: Studio Lumi: Sklep (A3)

> Przyjęty 2026-11-30.

## Cel i odbiorca
- **Cel biznesowy:** dodatkowy przychód bez dodatkowej pracy. Salon sprzedaje kosmetyki, które i tak poleca przy fotelu, oraz karty podarunkowe na usługi.
- **Odbiorca demo:** właścicielka małej firmy usługowej, która ocenia, czy da się dołożyć sklep do jej strony z rezerwacjami; drugorzędnie rekruter (własna wtyczka, testy, płatności).
- **Persony (fikcyjne):**
  - *Klientka po wizycie*: telefon w ręku, chce dokupić to, czego użyto w salonie, i odebrać w paczkomacie.
  - *Osoba kupująca prezent*: nie zna się na kosmetykach, chce karty, która dotrze mailem od razu.
  - *Właścicielka*: dodaje produkty, widzi zamówienia, rozlicza karty przy kasie, bez programisty.

## Metafora
Paleta i fonty z A1/A2 zostają (terakota, krem, ciemny brąz; EB Garamond + DM Sans). Metafora decyduje o układzie i ruchu.

| | Zdanie | Układ i paleta | Typografia | Ruch |
|---|---|---|---|---|
| **A** | „Półka w oknie salonu: produkty stoją w porannym świetle” | produkty na poziomych liniach półek, długie miękkie cienie, dużo kremu | małe podpisy jak etykiety półkowe | cień przesuwa się raz przy wejściu |
| **B (wybrana)** | „Karteczka od fryzjerki: to, co po wizycie dostajesz na kartce z dopiskiem, jak używać” | zakupy zaczynają się od usługi („byłam na balayage”), zestaw wygląda jak krótka recepta; kartka jaśniejsza od tła, terakota tylko na podkreśleniach | duże nazwy w serifie, dawkowanie w DM Sans („2 razy w tygodniu, 5 minut”) | jedno podkreślenie rysowane przy dodaniu do koszyka |
| **C** | „Szuflada z recepturami: każdy produkt ma kartę katalogową” | równa siatka, tabela składu i zastosowania, chłodniejszy krem | cyfry tabelaryczne, numery produktów | wysunięcie karty |

Dlaczego B: wynika z argumentu sprzedażowego, łączy A3 z A2 (usługa → polecany zestaw) i nie wygląda jak domyślna siatka WooCommerce.

## Architektura: gdzie stoi sklep
Źródło planu mówi „WooCommerce w tym samym serwisie co rezerwacje”, a zasady domen „jeden etap = jedna subdomena”. Opcja 1 godzi oba:
- **1 (wybrana):** nowa instalacja `lumi-sklep.lukaszzychal.dev` z wtyczką i motywem A2 **oraz** WooCommerce i nową wtyczką `lumi-shop`. Pokazuje serwis po rozbudowie, a działające demo A2 zostaje nietknięte. Koszt: drugi WordPress i baza na serwerze demo, dane rezerwacji w A2 i A3 są osobne.
- **2:** doinstalować WooCommerce do `lumi-rezerwacje`. Taniej, ale zmienia skończone demo (wydajność 100, axe 0, złoty stan do powtórzenia) i znika etap „bez sklepu”.
- **3:** sam sklep bez rezerwacji. Najprościej, ale karta podarunkowa nie ma gdzie być zrealizowana.

Kod: katalog `shop/` w repo `lumi`; wtyczka i motyw A2 używane z `bookings/` (jedno źródło), zmiany sklepu we własnej wtyczce i motywie potomnym. Do ADR.

## Zakres
Pionowe plasterki, testy przed UI. Przy braku czasu najpierw odpada wszystko z „Później”, potem rozszerzenia plasterków 5–7 (wersja minimalna tych plasterków zostaje).

**MVP**
1. Ścieżka pionowa: produkt z wariantem → koszyk → kasa gościa → płatność testowa → mail w barwach marki.
2. Dostawa: paczkomat (własna wyszukiwarka punktów, wybór sprawdzany na serwerze), kurier, odbiór w salonie; próg darmowej dostawy. Bez prawdziwych nadań.
3. Polecane „po zabiegu”: usługa → zestaw; na stronie sklepu i w mailu po wizycie.
4. Karty podarunkowe na usługi: zakup, mail z kodem, saldo, użycie przy rezerwacji, rozliczenie w panelu (także częściowe, bo ceny usług są „od”). **Kluczowa logika**: czysty moduł PHP, księga operacji na karcie, test wyścigu (dwa rozliczenia tego samego salda: jedno wygrywa), zwolnienie blokady po odwołaniu wizyty.
5. Kody rabatowe (WooCommerce) + najniższa cena z 30 dni przy promocji (własny moduł).
6. Odstąpienie od umowy online: formularz, potwierdzenie, mail z potwierdzeniem przyjęcia.
7. Strony przykładowe (regulamin, zwroty, prywatność), karta produktu (skład, pojemność, cena za 100 ml), konto demo z ograniczonym panelem, reset nocny.

**Później (po MVP, każdy punkt osobno)**
- Przypomnienie o porzuconym koszyku (wymaga zgody klientki), feed Google Merchant, faktura testowa (Fakturownia, wymaga osobnego konta), etykieta nadania InPost ShipX w sandboxie (wymaga osobnego konta).

**Poza zakresem:** konto klientki, historia i punkty (A4), magazyn i wiele salonów (A5), subskrypcje (E2), konfigurator (E1), płatności i wysyłki produkcyjne.

## Oferta (fikcyjna marka własna „Lumi”)
| Produkt | Warianty | Cena | Polecany po |
|---|---|---|---|
| Szampon do włosów farbowanych | 250 / 500 ml | 49 / 79 zł | koloryzacja, balayage |
| Odżywka do włosów farbowanych | 250 ml | 54 zł | koloryzacja, balayage |
| Szampon chłodzący odcień blond | 250 ml | 56 zł | balayage |
| Maska z keratyną i lipidami | 200 ml | 69 zł | głęboka odbudowa |
| Olejek na końcówki | 50 ml | 59 zł | strzyżenie damskie, balayage |
| Mgiełka chroniąca przed ciepłem | 150 ml | 52 zł | strzyżenie damskie, stylizacja |
| Matowa pasta do włosów | 100 ml | 45 zł | strzyżenie męskie |
| Olejek do skórek z pestek moreli | 10 ml | 29 zł | manicure |
| Karta podarunkowa na usługi | 100 / 200 / 300 zł | = wartość | prezent |

Zestawy: „Po balayage”, „Po odbudowie” (rabat 10%). Dostawa: paczkomat 13,99 zł, kurier 16,99 zł, odbiór w salonie 0 zł, od 199 zł za darmo.

## Nagłówek strony sklepu
1. **„To, co poleciliśmy przy fotelu” (wybrany)**
2. „Salon na później”
3. „Włosy po wizycie też mają swój plan”

## Treści (inwentarz)
| Element | Status |
|---|---|
| Marka, adres, usługi, zespół | jest (fikcyjne, A1/A2) |
| Produkty, ceny, opisy, składy | do napisania; fikcyjne, bez obietnic leczniczych |
| Zdjęcia produktów | brak; etap 2: 3 warianty do wyboru (opakowania rysowane w kodzie / zdjęcia bez marki z licencją i własną etykietą / kadry bez produktu), bez cudzych marek |
| Regulamin, zwroty, prywatność | do napisania, oznaczone jako przykładowe (nie porada prawna) |
| Maile | rozszerzenie szablonu HTML z A2 |

## Languages
- Site: pl (lokalny salon, jak A2; hub pozostaje pl+en)
- Working docs: pl
- Public README: en
- Code and git: en

## Płatności i dostawa: co sprawdzone 2026-11-30
- WooCommerce 11.3.1 (WordPress ≥ 7.0) i WooCommerce Stripe Gateway 11.2.0: changelog wymienia BLIK (także instrukcje trybu testowego) i P24. **Decyzja:** oficjalna wtyczka Stripe; wspólny sandbox z innymi demami; BLIK testowo dowolne 6 cyfr. To nie jest integracja bezpośrednio z Przelewy24; tamta wymagałaby osobnego konta. Dostępność P24 w naszym sandboxie: do sprawdzenia w plasterku 1.
- Punkty InPost: publiczne API (`api-pl-points.easypack24.net/v1/points`) odpowiedziało 200 bez tokena (1753 paczkomaty w Warszawie). Dokumentacja jest niespójna co do tokena, więc potrzebny zapas: lokalna kopia punktów w cache. Geowidget wymaga tokena, dlatego własna lista zamiast mapy InPost.
- Odstąpienie online: dyrektywa (UE) 2023/2673 od 2026-06-19; polskiej ustawy nie udało się potwierdzić (projekt UC82 wstrzymany w czerwcu 2026 wg CMS).
- Karta tylko na usługi czy też na kosmetyki wpływa na VAT (bon jednego lub różnego przeznaczenia). Demo przyjmuje tylko usługi; w prawdziwym wdrożeniu rozstrzyga księgowość.

## Metryki sukcesu
- Płatność testowa od koszyka do maila przechodzi w e2e (karta i BLIK); podwójny webhook nie tworzy drugiej karty podarunkowej.
- Karta podarunkowa: saldo nigdy poniżej zera (test wyścigu), kod losowy i przechowywany jako skrót, limit prób.
- Kwoty i dostawa liczone tylko na serwerze; uprawnienie sprawdzane przy każdym podglądzie zamówienia.
- Lighthouse mobile ≥ 95 (wydajność, dostępność, praktyki) na stronie sklepu i produktu; kasa mierzona osobno, bo ładuje skrypty Stripe; SEO niżej tylko przez `noindex`.
- WCAG 2.2 AA: axe 0 we własnych stanach, cała kasa z klawiatury, 320 px i 200%.
- PHPUnit dla księgi kart, najniższej ceny z 30 dni, reguł dostawy, terminu odstąpienia.

## Ograniczenia i zasady
- **Mobile-first** (390 px najpierw), cele ≥ 44 px. **Indeksowanie OFF** (`ALLOW_INDEXING=false`, noindex, baner demo); SEO/GEO przygotowane za flagą.
- Płatności tylko testowe, klucze tylko w `.env`; `lumi-shop` odrzuca klucze nie-testowe. Maile do Mailpit, dane fikcyjne, reset 3:00.
- Bez page builderów.

## Ryzyka i pytania otwarte
- **Czas:** plan daje 1–1,5 tyg.; najdroższe są plasterki 4 i 2.
- **Wspólny sandbox Stripe z innymi demami:** webhooki obcych zamówień muszą być ignorowane w obie strony; po nocnym resecie numery zamówień się powtarzają, więc sprawdzić klucze idempotencji i spóźnione webhooki.
- **Wydajność:** bloki koszyka i kasy WooCommerce ładują dużo JS; mierzyć od plasterka 1.
- **Pamięć serwera:** drugi WordPress z bazą; zmierzyć przed wdrożeniem.
- **Karta a `lumi-booking`:** rezerwacje potrzebują punktu zaczepienia (hook), bez zależności A2 od sklepu.
