<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Support;

use Lumi\Booking\Domain\SlotRepository;
use Lumi\Booking\Domain\SlotTaken;
use Lumi\Booking\Domain\TimeRange;

/** Atomowy fake repozytorium slotów (jak klucz główny + transakcja w bazie). */
final class InMemorySlotRepository implements SlotRepository
{
    /** @var array<string, true> klucz "staffId|timestamp" */
    private array $taken = [];

    public function occupiedSlots(int $staffId, TimeRange $range): array
    {
        $out = [];
        foreach (array_keys($this->taken) as $key) {
            [$sid, $ts] = array_map('intval', explode('|', $key));
            if ($sid === $staffId && $ts >= $range->start->getTimestamp() && $ts < $range->end->getTimestamp()) {
                $out[] = (new \DateTimeImmutable('@' . $ts))->setTimezone(new \DateTimeZone('UTC'));
            }
        }
        usort($out, static fn ($a, $b) => $a <=> $b);
        return $out;
    }

    public function claim(int $staffId, array $slots): void
    {
        foreach ($slots as $slot) {
            if (isset($this->taken[$this->key($staffId, $slot)])) {
                throw new SlotTaken('Slot zajęty: ' . $slot->format(DATE_ATOM));
            }
        }
        foreach ($slots as $slot) {
            $this->taken[$this->key($staffId, $slot)] = true;
        }
    }

    public function release(int $staffId, array $slots): void
    {
        foreach ($slots as $slot) {
            unset($this->taken[$this->key($staffId, $slot)]);
        }
    }

    public function count(): int
    {
        return count($this->taken);
    }

    private function key(int $staffId, \DateTimeImmutable $slot): string
    {
        return $staffId . '|' . $slot->getTimestamp();
    }
}
