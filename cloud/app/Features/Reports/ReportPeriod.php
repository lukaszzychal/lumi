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

    /** Longest range the screen shows; longer ranges go to the CSV export. */
    public const SCREEN_MAX_DAYS = 366;

    /** Longest range one CSV export may cover, so a single job stays bounded. */
    public const EXPORT_MAX_DAYS = 731;

    /** Dates are Y-m-d strings already validated by ReportFilterRequest; missing ones default to the last 30 days. */
    public static function fromInput(?string $from, ?string $to): self
    {
        $end = $to !== null ? CarbonImmutable::createFromFormat('!Y-m-d', $to) : CarbonImmutable::today();
        $start = $from !== null ? CarbonImmutable::createFromFormat('!Y-m-d', $from) : $end->subDays(29);
        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }
        if ($start->diffInDays($end) > self::SCREEN_MAX_DAYS) {
            $start = $end->subDays(self::SCREEN_MAX_DAYS);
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
