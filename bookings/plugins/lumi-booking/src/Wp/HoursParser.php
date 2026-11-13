<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/**
 * Zamienia tekst z pól w panelu na dane grafiku i z powrotem. Czyste PHP (bez WordPressa), testowane PHPUnit-em.
 *
 * Godziny dnia: "09:00-19:00" albo "09:00-13:00, 14:00-18:00"; puste pole = dzień wolny od pracy.
 * Urlopy: jedna linia na przedział: "2026-11-06" albo "2026-11-10 do 2026-11-12".
 */
final class HoursParser
{
    /**
     * @return list<array{0:string,1:string}>
     * @throws \InvalidArgumentException przy błędnym formacie
     */
    public static function parseDay(string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            return [];
        }
        $windows = [];
        foreach (preg_split('/\s*,\s*/', $text) ?: [] as $part) {
            if (!preg_match('/^(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})$/', trim($part), $m)) {
                throw new \InvalidArgumentException("Błędny zapis godzin: „{$part}”. Użyj formatu 09:00-19:00.");
            }
            $from = self::time((int) $m[1], (int) $m[2]);
            $to = self::time((int) $m[3], (int) $m[4]);
            if ($from >= $to) {
                throw new \InvalidArgumentException("Koniec pracy musi być po początku: „{$part}”.");
            }
            $windows[] = [$from, $to];
        }
        usort($windows, static fn ($a, $b) => strcmp($a[0], $b[0]));
        for ($i = 1; $i < count($windows); $i++) {
            if ($windows[$i][0] < $windows[$i - 1][1]) {
                throw new \InvalidArgumentException('Okna pracy w jednym dniu nie mogą na siebie zachodzić.');
            }
        }
        return $windows;
    }

    /**
     * @param array<int,string> $texts klucz = dzień ISO (1 poniedziałek ... 7 niedziela)
     * @return array<int, list<array{0:string,1:string}>>
     */
    public static function parseWeek(array $texts): array
    {
        $week = [];
        foreach ($texts as $isoDay => $text) {
            if ($isoDay < 1 || $isoDay > 7) {
                throw new \InvalidArgumentException('Dzień tygodnia poza zakresem 1-7.');
            }
            $windows = self::parseDay((string) $text);
            if ($windows !== []) {
                $week[(int) $isoDay] = $windows;
            }
        }
        ksort($week);
        return $week;
    }

    /**
     * @return list<array{0:string,1:string}>
     * @throws \InvalidArgumentException
     */
    public static function parseDaysOff(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (!preg_match('/^(\d{4}-\d{2}-\d{2})(?:\s+do\s+(\d{4}-\d{2}-\d{2}))?$/u', $line, $m)) {
                throw new \InvalidArgumentException("Błędny zapis urlopu: „{$line}”. Użyj 2026-11-10 albo 2026-11-10 do 2026-11-12.");
            }
            $from = $m[1];
            $to = $m[2] ?? $m[1];
            foreach ([$from, $to] as $d) {
                $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $d);
                if ($dt === false || $dt->format('Y-m-d') !== $d) {
                    throw new \InvalidArgumentException("Nieistniejąca data: {$d}.");
                }
            }
            if ($to < $from) {
                throw new \InvalidArgumentException("Koniec urlopu przed początkiem: „{$line}”.");
            }
            $out[] = [$from, $to];
        }
        return $out;
    }

    /** @param list<array{0:string,1:string}> $windows */
    public static function formatDay(array $windows): string
    {
        return implode(', ', array_map(static fn ($w) => $w[0] . '-' . $w[1], $windows));
    }

    /** @param list<array{0:string,1:string}> $daysOff */
    public static function formatDaysOff(array $daysOff): string
    {
        return implode("\n", array_map(static fn ($r) => $r[0] === $r[1] ? $r[0] : $r[0] . ' do ' . $r[1], $daysOff));
    }

    private static function time(int $h, int $m): string
    {
        if ($h > 24 || $m > 59 || ($h === 24 && $m > 0)) {
            throw new \InvalidArgumentException(sprintf('Nieprawidłowa godzina %d:%02d.', $h, $m));
        }
        return sprintf('%02d:%02d', $h, $m);
    }
}
