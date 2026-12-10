<?php

declare(strict_types=1);

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $user_id
 * @property int|null $salon_id
 * @property string $kind
 * @property \Illuminate\Support\Carbon $period_from
 * @property \Illuminate\Support\Carbon $period_to
 * @property string $status
 * @property string|null $path
 * @property int|null $row_count
 * @property \Illuminate\Support\Carbon|null $finished_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read Salon|null $salon
 */
class ReportExport extends Model
{
    use BelongsToTenant;

    protected $attributes = ['status' => 'queued'];

    protected $fillable = ['user_id', 'salon_id', 'kind', 'period_from', 'period_to', 'status', 'path', 'row_count', 'finished_at'];

    protected function casts(): array
    {
        return ['period_from' => 'date', 'period_to' => 'date', 'finished_at' => 'datetime'];
    }

    /** @return BelongsTo<Salon, $this> */
    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }
}
