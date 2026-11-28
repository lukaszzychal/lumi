<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/** Three sample blog articles of the fictional salon. Re-running the seed restores their text. */
final class DemoArticles
{
    private const IMAGES = '/wp-content/themes/lumi/assets/images/';

    /** @return list<array{slug:string,title:string,date:string,excerpt:string,content:string}> */
    public static function all(): array
    {
        return [
            [
                'slug' => 'balayage-pierwsze-dwa-tygodnie',
                'title' => 'Balayage: pierwsze dwa tygodnie po wizycie',
                'date' => '2026-11-18 09:00:00',
                'excerpt' => 'Kiedy umyć włosy pierwszy raz, czym je myć i dlaczego basen może poczekać.',
                'content' => self::content([
                    ['p', 'Balayage wygląda najlepiej wtedy, gdy kolor ma czas się ułożyć. Przez pierwsze dwa tygodnie liczy się głównie to, czego nie robisz.'],
                    ['img', 'gallery-1-balayage', 'Kobieta od tyłu z długimi falowanymi włosami w odcieniu miodowego blondu, w tle salon'],
                    ['h', 'Pierwsze mycie po dwóch dniach'],
                    ['p', 'Jeśli możesz, poczekaj z myciem około 48 godzin. Potem używaj letniej wody: gorąca szybciej wypłukuje tonowanie. Dwa lub trzy mycia w tygodniu zwykle wystarczą.'],
                    ['h', 'Szampon łagodny, maska raz w tygodniu'],
                    ['p', 'Wybierz szampon do włosów farbowanych. Fioletowy zostaw na moment, gdy zobaczysz żółte tony, bo używany zbyt często robi włosy szarymi. Rozjaśnione końce lubią maskę, ale nakładaną od połowy długości, nie od skóry.'],
                    ['h', 'Ciepło, słońce i chlor'],
                    ['p', 'Przed suszarką i prostownicą nałóż preparat chroniący przed ciepłem. Z basenem poczekaj dwa tygodnie, a później przed wejściem zmocz włosy czystą wodą: wchłoną mniej chloru.'],
                    ['h', 'Kiedy wrócić'],
                    ['p', 'Odrost przy balayage jest miękki, więc samo odświeżenie tonu wystarcza zwykle po 8–12 tygodniach. Jeśli kolor po dwóch tygodniach nie jest taki, jak się umawialiśmy, napisz do nas, zanim sięgniesz po farbę z drogerii.'],
                ]),
            ],
            [
                'slug' => 'jak-rozmawiac-o-strzyzeniu',
                'title' => 'Jak powiedzieć, czego chcesz, zanim pójdą w ruch nożyczki',
                'date' => '2026-11-10 09:00:00',
                'excerpt' => 'Trzy zdjęcia, dwa zdania i jedno pytanie, które oszczędzają rozczarowań.',
                'content' => self::content([
                    ['p', '„Tylko końcówki” znaczy dla jednej osoby centymetr, dla drugiej pięć. Dlatego każdą wizytę zaczynamy od rozmowy przed lustrem, na suchych włosach.'],
                    ['img', 'gallery-2-tools', 'Nożyczki fryzjerskie, grzebień i lniana ściereczka na dębowym blacie, obok butelka z atomizerem'],
                    ['h', 'Przynieś zdjęcia, także te nieudane'],
                    ['p', 'Dwa zdjęcia tego, co Ci się podoba, i jedno tego, czego nie chcesz. To trzecie mówi nam najwięcej. Najlepiej, gdy osoba na zdjęciu ma włosy podobnej grubości i skrętu.'],
                    ['h', 'Pokaż długość palcem'],
                    ['p', 'Zamiast centymetrów wskaż miejsce: obojczyk, broda, linia ucha. Pamiętaj, że włosy kręcone po wyschnięciu skracają się bardziej niż proste.'],
                    ['h', 'Powiedz, ile masz rano czasu'],
                    ['p', 'Pięć minut i pięćdziesiąt minut to dwie różne fryzury. Jeśli nie używasz szczotki ani prostownicy, powiedz to od razu. Dobierzemy cięcie, które układa się samo.'],
                    ['h', 'Zapytaj, jak to będzie wyglądać za dwa miesiące'],
                    ['p', 'Grzywka i krótki bob wymagają częstszych wizyt, dłuższe warstwy rzadszych. Lepiej wiedzieć to przed cięciem niż po nim.'],
                ]),
            ],
            [
                'slug' => 'manicure-hybrydowy-na-dluzej',
                'title' => 'Manicure hybrydowy na dłużej: pięć prostych nawyków',
                'date' => '2026-11-03 09:00:00',
                'excerpt' => 'Oliwka, rękawiczki i kilka przyzwyczajeń, dzięki którym lakier nie odchodzi po tygodniu.',
                'content' => self::content([
                    ['p', 'Hybryda najczęściej odchodzi od brzegu, a nie ze środka. Winne są zwykle woda, detergenty i używanie paznokci jako narzędzia.'],
                    ['img', 'gallery-6-manicure', 'Dłonie z jasnym manicure trzymające ceramiczny kubek kawy'],
                    ['h', 'Przed wizytą nie kremuj dłoni'],
                    ['p', 'Tłusta płytka gorzej trzyma lakier. Krem odłóż na czas po wizycie.'],
                    ['h', 'Do zmywania zakładaj rękawiczki'],
                    ['p', 'Długi kontakt z gorącą wodą i płynem osłabia brzeg lakieru. Rękawiczki przydają się też przy środkach do łazienki.'],
                    ['h', 'Oliwka codziennie, jedna kropla'],
                    ['p', 'Wmasuj ją w skórki wieczorem. Suche skórki odstają i ciągną za sobą lakier.'],
                    ['h', 'Nie piłuj i nie zrywaj'],
                    ['p', 'Skracanie w domu otwiera brzeg. Jeśli lakier się zahacza, przyjdź na poprawkę. Zerwana hybryda zabiera wierzchnią warstwę paznokcia.'],
                    ['h', 'Zaplanuj zdjęcie'],
                    ['p', 'Po około trzech tygodniach odrost przesuwa ciężar paznokcia i łatwiej o złamanie. Jeśli płytka piecze albo skóra wokół robi się czerwona, zdejmij lakier wcześniej i pokaż dłonie lekarzowi.'],
                ]),
            ],
        ];
    }

    /** @param list<array{0:string,1:string,2?:string}> $parts */
    private static function content(array $parts): string
    {
        $blocks = array_map(static fn (array $part): string => match ($part[0]) {
            'h' => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$part[1]}</h2>\n<!-- /wp:heading -->",
            'img' => "<!-- wp:image {\"sizeSlug\":\"full\",\"linkDestination\":\"none\"} -->\n<figure class=\"wp-block-image size-full\"><img src=\"" . self::IMAGES . "{$part[1]}.webp\" alt=\"{$part[2]}\"/></figure>\n<!-- /wp:image -->",
            default => "<!-- wp:paragraph -->\n<p>{$part[1]}</p>\n<!-- /wp:paragraph -->",
        }, $parts);
        return implode("\n\n", $blocks);
    }
}
