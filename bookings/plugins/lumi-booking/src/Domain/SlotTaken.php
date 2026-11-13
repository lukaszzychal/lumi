<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** Slot został zajęty przez kogoś innego (kolizja przy zapisie). */
final class SlotTaken extends \RuntimeException
{
}
