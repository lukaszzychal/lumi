<?php

declare(strict_types=1);

namespace App\Domain\Reporting;

/**
 * CSV the way Polish Excel opens it: semicolons, BOM for UTF-8, and cells that cannot start a formula.
 */
final class CsvDocument
{
    /**
     * @param  list<string>  $header
     * @param  iterable<array<int, string|int|float|null>>  $rows
     */
    public static function render(array $header, iterable $rows): string
    {
        $out = "\u{FEFF}".self::line($header);
        foreach ($rows as $row) {
            $out .= self::line(array_values($row));
        }

        return $out;
    }

    /** @param array<int, string|int|float|null> $cells */
    private static function line(array $cells): string
    {
        return implode(';', array_map(self::cell(...), $cells))."\r\n";
    }

    private static function cell(string|int|float|null $value): string
    {
        $text = (string) $value;
        // Formula injection: a cell starting with = + - @ would run in a spreadsheet; numbers stay numbers.
        if ($text !== '' && ! is_int($value) && ! is_float($value) && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $text = "'".$text;
        }
        if (preg_match('/[";\r\n]/', $text) === 1) {
            $text = '"'.str_replace('"', '""', $text).'"';
        }

        return $text;
    }
}
