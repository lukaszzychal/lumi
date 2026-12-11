<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Tests over HTTP against the local stack. A plain `phpunit` run skips them when the stack is down; `make
 * plugin-integration` sets LUMI_REQUIRE_STACK=1, so there a missing stack fails instead of passing with nothing checked.
 */
abstract class StackTestCase extends TestCase
{
    protected function setUp(): void
    {
        if (ApiClient::reachable()) {
            return;
        }
        if (getenv('LUMI_REQUIRE_STACK') === '1') {
            self::fail('Local stack is not reachable at ' . ApiClient::local()->base . ' (make up install).');
        }
        self::markTestSkipped('Local stack is not running (make up install).');
    }
}
