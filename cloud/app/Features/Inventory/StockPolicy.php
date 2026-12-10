<?php

declare(strict_types=1);

namespace App\Features\Inventory;

use App\Models\User;

final class StockPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role?->managesStock() === true;
    }

    /** Recording a movement in a salon: deliveries, sales, stock-takes and transfers out of it. */
    public function record(User $user, int $salonId): bool
    {
        return $this->viewAny($user) && $user->canSeeSalon($salonId);
    }
}
