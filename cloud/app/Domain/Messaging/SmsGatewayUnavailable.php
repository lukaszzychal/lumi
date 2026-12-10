<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use RuntimeException;

final class SmsGatewayUnavailable extends RuntimeException {}
