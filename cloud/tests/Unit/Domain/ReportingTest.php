<?php

use App\Domain\Reporting\CsvDocument;
use App\Domain\Reporting\Utilisation;
use App\Domain\Shared\Money;

it('computes utilisation and caps it at 100 percent', function () {
    expect(Utilisation::percent(330, 660))->toBe(50)
        ->and(Utilisation::percent(900, 660))->toBe(100)
        ->and(Utilisation::percent(10, 0))->toBe(0);
});

it('writes CSV for Polish spreadsheets with a BOM and semicolons', function () {
    $csv = CsvDocument::render(['Salon', 'Przychód'], [['Mokotów', 125000], ['Wola; "Centrum"', 9900]]);

    expect($csv)->toStartWith("\u{FEFF}Salon;Przychód\r\n")
        ->toContain("Mokotów;125000\r\n")
        ->toContain("\"Wola; \"\"Centrum\"\"\";9900\r\n");
});

it('neutralises cells that a spreadsheet would run as a formula', function () {
    $csv = CsvDocument::render(['Klient'], [['=HYPERLINK("http://x")'], ['@SUM(A1)'], [-50]]);

    expect($csv)->toContain("'=HYPERLINK")
        ->toContain("'@SUM(A1)")
        ->toContain("\r\n-50\r\n");
});

it('formats grosze as Polish złoty', function () {
    expect(Money::format(12500))->toBe("125\u{00A0}zł")
        ->and(Money::format(123456))->toBe("1\u{00A0}234,56\u{00A0}zł")
        ->and(Money::format(-905))->toBe("-9,05\u{00A0}zł");
});
