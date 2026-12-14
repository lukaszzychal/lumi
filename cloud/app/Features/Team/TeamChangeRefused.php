<?php

declare(strict_types=1);

namespace App\Features\Team;

use DomainException;

/** A team rule said no; carries the form field the message belongs to. */
final class TeamChangeRefused extends DomainException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}
