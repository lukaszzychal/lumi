<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Messaging\SmsStatus;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Outbox of every text message a chain sent (or tried to). In the demo the sandbox gateway delivers nowhere.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int|null $salon_id
 * @property int|null $appointment_id
 * @property string $kind
 * @property string $to
 * @property string $body
 * @property int $parts
 * @property string $gateway
 * @property SmsStatus $status
 * @property string|null $provider_id
 * @property Carbon|null $sent_at
 * @property Carbon $created_at
 * @property-read Salon|null $salon
 */
class SmsMessage extends Model
{
    use BelongsToTenant;

    public const KIND_REMINDER = 'reminder';

    protected $fillable = ['salon_id', 'appointment_id', 'kind', 'to', 'body', 'parts', 'gateway', 'status', 'provider_id', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'parts' => 'integer', 'status' => SmsStatus::class];
    }

    /** @return BelongsTo<Salon, $this> */
    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }
}
