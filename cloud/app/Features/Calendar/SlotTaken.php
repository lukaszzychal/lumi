<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use RuntimeException;

final class SlotTaken extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Ta stylistka ma już wizytę w tym czasie. Wybierz inną godzinę lub osobę.');
    }
}
