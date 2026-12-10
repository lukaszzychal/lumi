<?php

declare(strict_types=1);

namespace App\Features\Reports;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;

/** Inclusive range of whole days in the salon's time zone. */
final readonly class ReportPeriod
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    public static function fromInput(?string $from, ?string $to): self
    {
        $end = $to !== null ? CarbonImmutable::parse($to)->startOfDay() : CarbonImmutable::today();
        $start = $from !== null ? CarbonImmutable::parse($from)->startOfDay() : $end->subDays(29);
        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }
        // A year is plenty for the screen; longer ranges go to the CSV export.
        if ($start->diffInDays($end) > 366) {
            $start = $end->subDays(366);
        }

        return new self($start, $end);
    }

    public function startsAt(): CarbonImmutable
    {
        return $this->from->startOfDay();
    }

    public function endsBefore(): CarbonImmutable
    {
        return $this->to->addDay()->startOfDay();
    }

    /** @return iterable<CarbonInterface> */
    public function days(): iterable
    {
        return CarbonPeriod::create($this->from, $this->to);
    }
}
