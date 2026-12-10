<?php

declare(strict_types=1);

namespace App\Features\Inventory;

use App\Models\StockLevel;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class LowStockNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly StockLevel $level) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** @return array<string, mixed> */
    public function toArray(User $notifiable): array
    {
        return [
            'kind' => 'low_stock',
            'text' => sprintf('Kończy się %s w salonie %s: zostało %d %s.', $this->level->product->name, $this->level->salon->name, $this->level->quantity, $this->level->product->unit),
            'url' => '/magazyn?salon='.$this->level->salon_id,
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Niski stan: '.$this->level->product->name)
            ->markdown('mail.low-stock', ['level' => $this->level, 'name' => $notifiable->name]);
    }
}
