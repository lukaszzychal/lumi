<?php

namespace Database\Seeders;

use App\Domain\Access\Role;
use App\Domain\Billing\Plan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Other customers of the platform, so the operator dashboard has a realistic mix: plans, trials, a late
 * payment, cancellations and a trial that never paid. They have no demo logins and no Stripe customer;
 * the subscription rows mirror what Cashier stores after Stripe webhooks.
 */
class PlatformCustomersSeeder extends Seeder
{
    /**
     * name, plan, Stripe status (null = no subscription), created (days ago), free trial ends (days from today; every chain starts with one),
     * subscription ended (days ago), active accounts, SMS parts this month
     *
     * @var list<array{0: string, 1: Plan, 2: string|null, 3: int, 4: int, 5: int|null, 6: int, 7: int}>
     */
    private const CUSTOMERS = [
        ['Salon Bella, Kraków', Plan::Salon, 'active', 210, -180, null, 9, 210],
        ['Cięcie i Kolor, Gdańsk', Plan::Start, 'active', 150, -136, null, 3, 64],
        ['Studio Fryz, Wrocław', Plan::Chain, 'active', 185, -171, null, 34, 1240],
        ['Nożyczki, Poznań', Plan::Start, 'active', 60, -46, null, 4, 98],
        ['Loki i Fale, Łódź', Plan::Salon, 'past_due', 120, -106, null, 7, 150],
        ['Atelier Włosów, Lublin', Plan::Salon, 'trialing', 10, 4, null, 5, 12],
        ['Barber Północ, Gdynia', Plan::Start, 'trialing', 3, 11, null, 2, 0],
        ['Grzywka, Katowice', Plan::Start, 'canceled', 150, -136, 12, 3, 0],
        ['Pracownia Koloru, Szczecin', Plan::Salon, 'canceled', 215, -201, 50, 6, 0],
        ['Kosmo Hair, Toruń', Plan::Start, null, 58, -44, null, 2, 0],
        ['Fryzjernie Wisła, Kraków', Plan::Chain, 'active', 95, -81, null, 41, 1630],
        ['Salon Prosto, Rzeszów', Plan::Salon, 'active', 30, -16, null, 11, 280],
    ];

    public function run(): void
    {
        $today = CarbonImmutable::now();
        $password = Hash::make(Str::password(32));

        foreach (self::CUSTOMERS as [$name, $plan, $status, $createdDaysAgo, $trialEnds, $endedDaysAgo, $seats, $sms]) {
            $created = $today->subDays($createdDaysAgo)->setTime(10, 0);
            $slug = Str::slug(Str::before($name, ','));
            $tenantId = DB::table('tenants')->insertGetId([
                'name' => $name, 'slug' => $slug, 'plan' => $plan->value, 'is_demo' => false,
                'trial_ends_at' => $today->addDays($trialEnds)->startOfDay(),
                'created_at' => $created, 'updated_at' => $today,
            ]);
            $salonId = DB::table('salons')->insertGetId([
                'tenant_id' => $tenantId, 'name' => Str::before($name, ','), 'street' => 'ul. Przykładowa 1', 'city' => Str::after($name, ', '),
                'phone' => '+4822'.str_pad((string) $tenantId, 7, '0', STR_PAD_LEFT), 'opening_hours' => json_encode(['1' => ['09:00', '18:00']]),
                'created_at' => $created, 'updated_at' => $today,
            ]);
            $this->team($tenantId, $salonId, $slug, $seats, $password, $created);
            if ($status !== null) {
                DB::table('subscriptions')->insert([
                    'tenant_id' => $tenantId, 'type' => 'default', 'stripe_id' => 'sub_demo_'.$slug, 'stripe_status' => $status,
                    'stripe_price' => 'price_demo_'.$plan->value, 'quantity' => 1,
                    'trial_ends_at' => $today->addDays($trialEnds)->startOfDay(),
                    'ends_at' => $endedDaysAgo === null ? null : $today->subDays($endedDaysAgo)->startOfDay(),
                    'created_at' => $created, 'updated_at' => $today,
                ]);
            }
            $this->smsThisMonth($tenantId, $salonId, $sms, $today);
        }
    }

    private function team(int $tenantId, int $salonId, string $slug, int $seats, string $password, CarbonImmutable $created): void
    {
        $rows = [];
        for ($i = 0; $i < $seats; $i++) {
            $rows[] = [
                'tenant_id' => $tenantId, 'salon_id' => $i === 0 ? null : $salonId,
                'role' => ($i === 0 ? Role::Owner : Role::Stylist)->value,
                'name' => $i === 0 ? 'Właścicielka' : "Stylistka {$i}", 'email' => "osoba{$i}@{$slug}.test",
                'password' => $password, 'is_active' => true, 'created_at' => $created, 'updated_at' => $created,
            ];
        }
        DB::table('users')->insert($rows);
    }

    /** Reminders of two SMS parts each (one part for an odd remainder), spread over the days of this month so far. */
    private function smsThisMonth(int $tenantId, int $salonId, int $parts, CarbonImmutable $today): void
    {
        $days = max(1, $today->day);
        $rows = [];
        for ($sent = 0, $i = 0; $sent < $parts; $i++) {
            $size = min(2, $parts - $sent);
            $at = $today->startOfMonth()->addDays($i % $days)->setTime(9, 0);
            $rows[] = [
                'tenant_id' => $tenantId, 'salon_id' => $salonId, 'kind' => 'reminder', 'to' => '+48500000000',
                'body' => 'Przypomnienie o jutrzejszej wizycie (demo).', 'parts' => $size, 'gateway' => 'sandbox',
                'status' => 'sent', 'sent_at' => $at, 'created_at' => $at, 'updated_at' => $at,
            ];
            $sent += $size;
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sms_messages')->insert($chunk);
        }
    }
}
