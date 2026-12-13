<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Billing\Plan;
use App\Domain\Billing\SubscriptionState;
use App\Domain\Messaging\SmsStatus;
use App\Features\Platform\PlatformReport;
use App\Models\Tenant;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Each chain's plan, subscription state, seats and SMS this month against its plan's limits. */
class TenantUsageTable extends TableWidget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $using = array_map(fn (SmsStatus $s) => $s->value, array_filter(SmsStatus::cases(), fn (SmsStatus $s) => $s->usesAllowance()));

        return $table
            ->heading('Użycie planów')
            ->description('Konta = aktywne osoby w zespole (wyłączone nie zajmują miejsca); SMS = części wysłane w tym miesiącu.')
            ->query(fn () => Tenant::query()
                ->with('subscriptions')
                ->withCount(['users as seats_used' => fn ($q) => $q->where('is_active', true)])
                ->withSum(['smsMessages as sms_parts' => fn ($q) => $q->whereIn('status', $using)->where('created_at', '>=', now()->startOfMonth())], 'parts'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Sieć')->searchable()->sortable(),
                TextColumn::make('plan')->label('Plan')->badge()->formatStateUsing(fn (Plan $state) => $state->label()),
                TextColumn::make('state')->label('Abonament')->badge()
                    ->state(fn (Tenant $record) => PlatformReport::state($record)->label())
                    ->color(fn (Tenant $record) => match (PlatformReport::state($record)) {
                        SubscriptionState::Active => 'success',
                        SubscriptionState::Trialing => 'info',
                        SubscriptionState::PastDue => 'warning',
                        SubscriptionState::Canceled, SubscriptionState::None => 'gray',
                    }),
                TextColumn::make('seats_used')->label('Konta / limit')->sortable()
                    ->formatStateUsing(fn (int $state, Tenant $record) => "{$state} / {$record->plan->limits()->staff}"),
                TextColumn::make('sms_parts')->label('SMS / limit')->sortable()
                    ->formatStateUsing(fn ($state, Tenant $record) => ((int) $state).' / '.$record->plan->limits()->smsPerMonth)
                    ->placeholder('0'),
                TextColumn::make('created_at')->label('Klient od')->date('d.m.Y')->sortable(),
            ])
            ->paginated([10, 25]);
    }
}
