<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tenants\Tables;

use App\Domain\Billing\Plan;
use App\Models\Tenant;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TenantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Sieć')->searchable()->sortable(),
                TextColumn::make('plan')->label('Plan')->badge()->formatStateUsing(fn (Plan $state) => $state->label()),
                TextColumn::make('salons_count')->label('Salony')->sortable(),
                TextColumn::make('users_count')->label('Zespół')->sortable(),
                TextColumn::make('subscription')->label('Stripe (test)')
                    ->state(fn (Tenant $record) => $record->subscriptions->first()->stripe_status ?? 'brak'),
                TextColumn::make('trial_ends_at')->label('Próba do')->date('d.m.Y')->placeholder('–')->sortable(),
                IconColumn::make('is_demo')->label('Demo')->boolean(),
            ])
            ->filters([
                SelectFilter::make('plan')->label('Plan')
                    ->options(collect(Plan::cases())->mapWithKeys(fn (Plan $p) => [$p->value => $p->label()])->all()),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()])
            ->toolbarActions([]);
    }
}
