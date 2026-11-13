<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** Źródło „teraz”. Wstrzykiwane, żeby testy nie zależały od prawdziwego czasu. */
interface Clock
{
    public function now(): \DateTimeImmutable;
}
