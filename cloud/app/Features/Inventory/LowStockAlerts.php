<?php

declare(strict_types=1);

namespace App\Features\Inventory;

use App\Domain\Access\Role;
use App\Models\StockLevel;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Tells the salon's manager and the chain owner when a product drops to its threshold. */
final class LowStockAlerts
{
    public function afterCommit(StockLevel $level): void
    {
        // Only after the ledger line is committed: a rolled back sale must not raise an alert.
        DB::afterCommit(function () use ($level): void {
            $recipients = User::query()
                ->where('tenant_id', $level->tenant_id)
                ->where(function ($q) use ($level): void {
                    $q->where('role', Role::Owner->value)
                        ->orWhere(fn ($q) => $q->where('role', Role::Manager->value)->where('salon_id', $level->salon_id));
                })
                ->get();

            Notification::send($recipients, new LowStockNotification($level->load('product', 'salon')));
        });
    }
}
