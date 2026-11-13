<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Wp;

use Lumi\Booking\Wp\AdminRest;
use PHPUnit\Framework\TestCase;

final class AdminRestTest extends TestCase
{
    public function testShortensToFirstNameAndSurnameInitial(): void
    {
        self::assertSame('Anna K.', AdminRest::shortName('Anna Kowalska'));
        self::assertSame('Iga Ż.', AdminRest::shortName('Iga   żółć'));
    }

    public function testSingleNameStaysAsIs(): void
    {
        self::assertSame('Madonna', AdminRest::shortName('Madonna'));
        self::assertSame('', AdminRest::shortName('   '));
    }

    public function testUsesLastPartAsSurname(): void
    {
        self::assertSame('Jan K.', AdminRest::shortName('Jan Maria Kowalski'));
    }
}
