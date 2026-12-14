<?php

use App\Domain\Reporting\Kpi;

it('averages revenue per completed visit and never divides by zero', function () {
    expect(Kpi::averageTicket(100_00, 3))->toBe(33_33)
        ->and(Kpi::averageTicket(5_00, 0))->toBe(0);
});

it('counts no-shows against visits that were due', function () {
    expect(Kpi::noShowRate(1, 3))->toBe(25)
        ->and(Kpi::noShowRate(0, 0))->toBe(0)
        ->and(Kpi::noShowRate(2, 0))->toBe(100);
});
