<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tenants\Schemas;

use App\Domain\Billing\Plan;
use App\Models\Tenant;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class TenantInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name')->label('Nazwa'),
            TextEntry::make('plan')->label('Plan')->badge()->formatStateUsing(fn (Plan $state) => $state->label()),
            TextEntry::make('salons_count')->label('Salony')
                ->formatStateUsing(fn (int $state, Tenant $record) => $state.' z '.$record->plan->limits()->salons),
            TextEntry::make('users_count')->label('Konta w zespole')
                ->formatStateUsing(fn (int $state, Tenant $record) => $state.' z '.$record->plan->limits()->staff),
            TextEntry::make('subscription_status')->label('Subskrypcja Stripe (test)')
                ->state(fn (Tenant $record) => $record->subscriptions->first()->stripe_status ?? 'brak'),
            TextEntry::make('trial_ends_at')->label('Koniec okresu próbnego')->dateTime('d.m.Y')->placeholder('brak'),
            IconEntry::make('is_demo')->label('Konto demo')->boolean(),
            TextEntry::make('created_at')->label('Założona')->dateTime('d.m.Y'),
        ]);
    }
}
