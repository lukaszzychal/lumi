<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Auth;

enum CodeCheck
{
    case Valid;
    case Wrong;
    case Expired;
    case TooManyAttempts;
}
