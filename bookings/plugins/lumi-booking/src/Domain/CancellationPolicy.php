<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** The client's cancellation deadline, shared by the REST API, e-mails and reminders. */
final class CancellationPolicy
{
    public const MIN_HOURS = 12;
}
