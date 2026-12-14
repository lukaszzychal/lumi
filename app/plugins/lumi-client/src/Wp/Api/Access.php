<?php

declare(strict_types=1);

namespace Lumi\Client\Wp\Api;

/** Who may call a route. */
enum Access
{
    case Anyone;
    case Customer;
    case Owner;
}
