<?php

declare(strict_types=1);

namespace App\Features\Team;

use App\Domain\Access\Role;

/** What the team form says about a person, already validated and normalised. */
final readonly class TeamMemberData
{
    public function __construct(
        public string $name,
        public string $email,
        public ?string $phone,
        public Role $role,
        public ?int $salonId,
        public ?bool $active,
    ) {}
}
