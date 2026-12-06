<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Withdrawal;

/** 14 calendar days to withdraw from a distance contract, counted from receipt, until the end of the last day (Warsaw). */
final class WithdrawalDeadline
{
    public const DAYS = 14;
    private const ZONE = 'Europe/Warsaw';

    private function __construct(private readonly \DateTimeImmutable $end)
    {
    }

    public static function from(\DateTimeImmutable $received): self
    {
        $local = $received->setTimezone(new \DateTimeZone(self::ZONE));
        return new self($local->modify('+' . self::DAYS . ' days')->setTime(23, 59, 59));
    }

    public function end(): \DateTimeImmutable
    {
        return $this->end;
    }

    public function isOpen(\DateTimeImmutable $now): bool
    {
        return $now <= $this->end;
    }

    /** Calendar days left, today included; 0 when the deadline has passed. */
    public function daysLeft(\DateTimeImmutable $now): int
    {
        if (!$this->isOpen($now)) {
            return 0;
        }
        $today = $now->setTimezone(new \DateTimeZone(self::ZONE))->setTime(0, 0);
        return (int) $today->diff($this->end->setTime(0, 0))->days + 1;
    }
}
