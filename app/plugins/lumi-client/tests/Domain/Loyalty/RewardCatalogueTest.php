<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Domain\Loyalty;

use Lumi\Client\Domain\Loyalty\RewardCatalogue;
use PHPUnit\Framework\TestCase;

final class RewardCatalogueTest extends TestCase
{
    public function test_finds_a_reward_by_id_and_ignores_unknown_ids(): void
    {
        self::assertSame(300, RewardCatalogue::find('coffee-blowdry')?->cost);
        self::assertNull(RewardCatalogue::find('../etc/passwd'));
    }

    public function test_the_next_goal_is_the_cheapest_reward_not_covered_yet(): void
    {
        self::assertSame('coffee-blowdry', RewardCatalogue::nextGoal(0)?->id);
        self::assertSame('repair-treatment', RewardCatalogue::nextGoal(300)?->id);
        self::assertNull(RewardCatalogue::nextGoal(1000));
    }

    public function test_ids_are_unique(): void
    {
        $ids = array_map(static fn ($r) => $r->id, RewardCatalogue::all());
        self::assertSame($ids, array_values(array_unique($ids)));
    }
}
