# 0008. Dostęp demo jednym kliknięciem i nocny reset do złotego stanu

- Status: accepted (2026-12-10)
- Decyzja: koordynator za zgodą autora

## Kontekst
Rekruter albo właścicielka sieci ma w minutę zobaczyć aplikację z perspektywy każdej roli, bez zakładania konta i bez publikowania haseł. Goście będą zmieniać dane; rano demo ma wyglądać tak samo (Portfolio360 `docs/DEMO-RESET.md`).

## Rozważane opcje dostępu
1. **Przyciski na stronie logowania: „Właścicielka sieci”, „Kierowniczka salonu”, „Stylistka”, „Recepcja” (wybrana).** `POST /demo/{persona}` loguje na konto demo; działa tylko przy `LUMI_DEMO=true`, z osobnym limitem żądań.
2. **Wspólne hasło w opisie demo.** Trzeba je przepisywać; zachęca do prób na innych kontach.
3. **Magiczny link.** Wymaga maila; za dużo kroków.

## Rozważane opcje resetu
1. **`php artisan lumi:demo-reset`: tryb konserwacji, `migrate:fresh --seed`, czyszczenie Redis (kolejka, cache, sesje) i plików eksportu (wybrana).** Seeder jest deterministyczny (stałe ziarno) i liczy daty względem dziś: 8 tygodni historii i 2 tygodnie naprzód. Trwa ok. 5–6 s.
2. **Zrzut bazy (pg_dump) i odtworzenie.** Szybkie, ale daty w zrzucie się starzeją (wizyty „na jutro” po tygodniu są w przeszłości).

## Decyzja
Dostęp: opcja 1. Reset: opcja 1. Komenda odmawia działania bez `LUMI_DEMO=true`. Na serwerze `server/demo-reset.sh` zatrzymuje kolejkę i harmonogram, uruchamia reset, restartuje Mailpit (czyści skrzynkę) i sprawdza, że `/logowanie` zwraca 200. Wpis do `/etc/demo-reset/projects.conf`:

```
lumi-cloud|/srv/apps/lumi-cloud|server/demo-reset.sh
```

Ograniczenia demo (w politykach, ADR 0005): nikt nie usuwa sieci, konta demo nie zmieniają haseł, demo super-admin platformy (`platforma@lumi-cloud.test` / `lumi-demo`) tylko czyta. Prywatne konto admina platformy powstaje tylko ze zmiennych środowiska (hasło min. 16 znaków) i nie jest publikowane.

Baner demo na każdej stronie: sieć i klienci są zmyśleni, SMS-y i płatności testowe, dane wracają codziennie o 3:00. Cała aplikacja ma `noindex` (meta, nagłówek, `robots.txt`).

## Konsekwencje
- Zyskujemy: wejście w każdą rolę jednym kliknięciem, świeże daty po każdym resecie.
- Tracimy: zmiany gości znikają w nocy (tak ma być); w trakcie resetu (kilka sekund) aplikacja zwraca stronę konserwacji.
