<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tenants\Schemas;

use App\Domain\Billing\Plan;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

/** Only commercial fields are editable here; the chain's own data belongs to the chain. */
class TenantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('plan')
                ->label('Plan')
                ->options(collect(Plan::cases())->mapWithKeys(fn (Plan $p) => [$p->value => $p->label()])->all())
                ->required(),
            DateTimePicker::make('trial_ends_at')->label('Koniec okresu próbnego'),
        ]);
    }
}
