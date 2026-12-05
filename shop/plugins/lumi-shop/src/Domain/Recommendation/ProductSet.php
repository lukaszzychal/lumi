<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Recommendation;

/** Products recommended together after a visit, cheaper by a percent when bought as a whole. */
final class ProductSet
{
    /** @param list<string> $skus */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly array $skus,
        public readonly int $percent,
    ) {
        if (count(array_unique($skus)) < 2) {
            throw new \InvalidArgumentException('A set needs at least two different products.');
        }
        if ($percent < 1 || $percent > 50) {
            throw new \InvalidArgumentException('Set discount must be between 1 and 50 percent.');
        }
    }
}
