<?php

namespace Database\Seeders;

use App\Domain\Access\Role;
use App\Domain\Billing\Plan;
use App\Domain\Messaging\ReminderPolicy;
use App\Features\Auth\DemoPersona;
use App\Features\Inventory\LowStockNotification;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Golden demo state: "Studio Lumi" (three Warsaw salons, 8 weeks of history and 2 weeks ahead) and a smaller chain
 * "Fryzjernia Pod Lipą" that exists to show isolation. Dates are relative to today, so the demo is always current.
 * Visits and the stock ledger are written with bulk inserts in time order, which keeps a reset to a few seconds.
 * The random generator is seeded, so every reset produces the same data.
 */
class DemoChainSeeder extends Seeder
{
    private const WEEKS_BACK = 8;

    private const WEEKS_AHEAD = 2;

    private string $password;

    private CarbonImmutable $now;

    public function run(): void
    {
        mt_srand(2026);
        fake()->seed(2026);
        $this->password = Hash::make((string) config('lumi.demo_password'));
        $this->now = CarbonImmutable::now();

        $lumi = $this->chain('Studio Lumi', 'studio-lumi', Plan::Chain, true, [
            ['name' => 'Lumi Mokotów', 'street' => 'ul. Puławska 112', 'phone' => '+48224123010', 'priceFactor' => 1.1, 'hours' => self::hours('09:00', '20:00', '09:00', '16:00')],
            ['name' => 'Lumi Żoliborz', 'street' => 'ul. Słowackiego 27', 'phone' => '+48224123020', 'priceFactor' => 1.0, 'hours' => self::hours('09:00', '20:00', '09:00', '15:00')],
            ['name' => 'Lumi Praga', 'street' => 'ul. Ząbkowska 14', 'phone' => '+48224123030', 'priceFactor' => 0.9, 'hours' => self::hours('10:00', '19:00', '09:00', '15:00', mondayClosed: true)],
        ]);
        $this->lumiTeam($lumi);
        $this->history($lumi, clientsPerSalon: 140);
        $this->disabledAccount($lumi);

        $lipa = $this->chain('Fryzjernia Pod Lipą', 'pod-lipa', Plan::Salon, false, [
            ['name' => 'Pod Lipą Bałuty', 'street' => 'ul. Limanowskiego 61', 'phone' => '+48426301122', 'priceFactor' => 0.8, 'hours' => self::hours('09:00', '18:00', '09:00', '14:00'), 'city' => 'Łódź'],
            ['name' => 'Pod Lipą Widzew', 'street' => 'ul. Rokicińska 40', 'phone' => '+48426301133', 'priceFactor' => 0.8, 'hours' => self::hours('09:00', '18:00', null, null), 'city' => 'Łódź'],
        ]);
        $this->smallTeam($lipa);
        $this->history($lipa, clientsPerSalon: 50);
    }

    /** @param list<array<string, mixed>> $salons */
    private function chain(string $name, string $slug, Plan $plan, bool $demo, array $salons): Tenant
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => $slug, 'plan' => $plan, 'is_demo' => $demo, 'trial_ends_at' => $this->now->addDays(30)->startOfDay()]);
        // The chain has been a customer since its history starts (the operator dashboard counts new chains per month).
        $tenant->forceFill(['created_at' => $this->now->subWeeks(self::WEEKS_BACK + 4)->startOfDay()])->save();
        foreach ($salons as $s) {
            DB::table('salons')->insert([
                'tenant_id' => $tenant->id, 'name' => $s['name'], 'street' => $s['street'], 'city' => $s['city'] ?? 'Warszawa',
                'phone' => $s['phone'], 'opening_hours' => json_encode($s['hours']), 'is_demo' => $demo, 'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }
        $this->catalogue($tenant, collect($salons)->pluck('priceFactor', 'name')->all());

        return $tenant;
    }

    /** @return array<int, array{0: string, 1: string}|null> */
    private static function hours(string $open, string $close, ?string $satOpen, ?string $satClose, bool $mondayClosed = false): array
    {
        $week = [];
        for ($d = 1; $d <= 5; $d++) {
            $week[$d] = [$open, $close];
        }
        if ($mondayClosed) {
            $week[1] = null;
        }
        $week[6] = $satOpen !== null ? [$satOpen, $satClose] : null;
        $week[7] = null;

        return $week;
    }

    /** @param array<string, float> $priceFactors */
    private function catalogue(Tenant $tenant, array $priceFactors): void
    {
        // name => [category, minutes, base price zł, consumables [sku => quantity]]
        $services = [
            'Strzyżenie damskie' => ['Strzyżenie', 60, 150, ['SH-1000' => 15, 'CD-1000' => 15]],
            'Strzyżenie męskie' => ['Strzyżenie', 30, 80, ['SH-1000' => 10]],
            'Strzyżenie dziecięce' => ['Strzyżenie', 30, 60, []],
            'Modelowanie' => ['Stylizacja', 45, 110, ['SH-1000' => 15, 'TS-250' => 5]],
            'Upięcie okolicznościowe' => ['Stylizacja', 75, 220, ['TS-250' => 10]],
            'Koloryzacja jednolita' => ['Koloryzacja', 120, 320, ['KF-6-60' => 60, 'OX-6-1000' => 90, 'SH-1000' => 15]],
            'Odrost' => ['Koloryzacja', 90, 240, ['KF-6-60' => 40, 'OX-6-1000' => 60]],
            'Balayage' => ['Koloryzacja', 180, 650, ['BL-500' => 60, 'OX-6-1000' => 120, 'OL-100' => 5]],
            'Tonowanie' => ['Koloryzacja', 45, 140, ['KF-9-60' => 30, 'OX-3-1000' => 45]],
            'Rekonstrukcja włosów' => ['Pielęgnacja', 60, 190, ['RK-500' => 30]],
            'Olejowanie' => ['Pielęgnacja', 30, 90, ['OL-100' => 8]],
            'Konsultacja koloru' => ['Pielęgnacja', 15, 0, []],
        ];
        // sku => [name, brand, unit, unit cost in grosze, retail price in grosze or null]
        $products = [
            'SH-1000' => ['Szampon nawilżający 1000 ml', 'Lumi Pro', 'ml', 6, null],
            'CD-1000' => ['Odżywka wygładzająca 1000 ml', 'Lumi Pro', 'ml', 7, null],
            'TS-250' => ['Spray termoochronny 250 ml', 'Atelier', 'ml', 16, null],
            'KF-6-60' => ['Farba krem 6.0 ciemny blond', 'Atelier Color', 'ml', 42, null],
            'KF-9-60' => ['Toner 9.1 popielaty', 'Atelier Color', 'ml', 45, null],
            'OX-6-1000' => ['Oksydant 6%', 'Atelier Color', 'ml', 3, null],
            'OX-3-1000' => ['Oksydant 3%', 'Atelier Color', 'ml', 3, null],
            'BL-500' => ['Rozjaśniacz w proszku 500 g', 'Atelier Color', 'g', 26, null],
            'RK-500' => ['Maska rekonstruująca 500 ml', 'Lumi Pro', 'ml', 18, null],
            'OL-100' => ['Olejek arganowy 100 ml', 'Lumi Pro', 'ml', 55, null],
            'R-SH-250' => ['Szampon do włosów farbowanych 250 ml', 'Lumi Home', 'szt', 2400, 6900],
            'R-MS-200' => ['Maska regenerująca 200 ml', 'Lumi Home', 'szt', 2800, 7900],
            'R-OL-50' => ['Olejek do końcówek 50 ml', 'Lumi Home', 'szt', 2100, 5900],
            'R-SP-150' => ['Spray z filtrem UV 150 ml', 'Lumi Home', 'szt', 1900, 4900],
        ];

        foreach ($products as $sku => [$name, $brand, $unit, $cost, $retail]) {
            DB::table('products')->insert([
                'tenant_id' => $tenant->id, 'name' => $name, 'brand' => $brand, 'sku' => $sku, 'unit' => $unit,
                'unit_cost_grosz' => $cost, 'retail_price_grosz' => $retail, 'category' => self::productCategory($sku),
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }
        foreach (array_unique(array_column($services, 0)) as $category) {
            DB::table('service_categories')->insert(['tenant_id' => $tenant->id, 'name' => $category, 'created_at' => $this->now, 'updated_at' => $this->now]);
        }
        $productIds = DB::table('products')->where('tenant_id', $tenant->id)->pluck('id', 'sku');
        $salons = DB::table('salons')->where('tenant_id', $tenant->id)->pluck('id', 'name');

        foreach ($services as $name => [$category, $minutes, $price, $consumables]) {
            $serviceId = DB::table('services')->insertGetId(['tenant_id' => $tenant->id, 'name' => $name, 'category' => $category, 'created_at' => $this->now, 'updated_at' => $this->now]);
            foreach ($salons as $salonName => $salonId) {
                DB::table('salon_services')->insert([
                    'tenant_id' => $tenant->id, 'salon_id' => $salonId, 'service_id' => $serviceId,
                    // Round to full 5 zł, as salons price.
                    'price_grosz' => (int) (round($price * $priceFactors[$salonName] / 5) * 5 * 100),
                    'duration_minutes' => $minutes, 'is_active' => true, 'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
            foreach ($consumables as $sku => $quantity) {
                DB::table('service_consumables')->insert(['tenant_id' => $tenant->id, 'service_id' => $serviceId, 'product_id' => $productIds[$sku], 'quantity' => $quantity]);
            }
        }
    }

    private static function productCategory(string $sku): string
    {
        return match (true) {
            str_starts_with($sku, 'R-') => 'Sprzedaż',
            str_starts_with($sku, 'KF'), str_starts_with($sku, 'OX'), str_starts_with($sku, 'BL') => 'Koloryzacja',
            str_starts_with($sku, 'TS') => 'Stylizacja',
            default => 'Pielęgnacja',
        };
    }

    private function lumiTeam(Tenant $tenant): void
    {
        $salons = DB::table('salons')->where('tenant_id', $tenant->id)->pluck('id', 'name');
        $mokotow = $salons['Lumi Mokotów'];

        $this->person($tenant, 'Joanna Lis', DemoPersona::Owner->email(), Role::Owner, null, true);
        $this->person($tenant, 'Karolina Wrona', DemoPersona::Manager->email(), Role::Manager, $mokotow, true);
        $this->person($tenant, 'Natalia Kos', DemoPersona::Reception->email(), Role::Reception, $mokotow, true);
        $this->person($tenant, 'Marta Bielska', DemoPersona::Stylist->email(), Role::Stylist, $mokotow, true);
        foreach (['Ewa Sosnowska', 'Paulina Grab', 'Igor Malec'] as $name) {
            $this->person($tenant, $name, null, Role::Stylist, $mokotow);
        }

        $this->person($tenant, 'Agata Wiśniewska', null, Role::Manager, $salons['Lumi Żoliborz']);
        foreach (['Zofia Kruk', 'Helena Dąb', 'Oliwia Jasińska'] as $name) {
            $this->person($tenant, $name, null, Role::Stylist, $salons['Lumi Żoliborz']);
        }
        $this->person($tenant, 'Monika Zięba', null, Role::Manager, $salons['Lumi Praga']);
        $this->person($tenant, 'Julia Sowa', null, Role::Reception, $salons['Lumi Praga']);
        foreach (['Weronika Lipska', 'Kacper Nowicki', 'Ada Pawlak'] as $name) {
            $this->person($tenant, $name, null, Role::Stylist, $salons['Lumi Praga']);
        }
    }

    private function smallTeam(Tenant $tenant): void
    {
        $salons = DB::table('salons')->where('tenant_id', $tenant->id)->pluck('id', 'name');
        $this->person($tenant, 'Barbara Lipińska', null, Role::Owner, null);
        foreach ([['Dorota Wąs', 'Pod Lipą Bałuty'], ['Iwona Rak', 'Pod Lipą Bałuty'], ['Klara Lis', 'Pod Lipą Widzew']] as [$name, $salon]) {
            $this->person($tenant, $name, null, Role::Stylist, $salons[$salon]);
        }
    }

    /**
     * One switched-off account, so the team page shows the "wyłączone" state and "Włącz konto".
     * Added after the visit history so the seeded random sequence (and every other visit) stays the same.
     */
    private function disabledAccount(Tenant $tenant): void
    {
        $praga = (int) DB::table('salons')->where('tenant_id', $tenant->id)->where('name', 'Lumi Praga')->value('id');
        $this->person($tenant, 'Lena Kowal', null, Role::Stylist, $praga);
        DB::table('users')->where('tenant_id', $tenant->id)->where('name', 'Lena Kowal')->update(['is_active' => false]);
    }

    /** Demo personas get the public demo password; everybody else a random one nobody knows. */
    private function person(Tenant $tenant, string $name, ?string $email, Role $role, ?int $salonId, bool $demo = false): void
    {
        DB::table('users')->insert([
            'tenant_id' => $tenant->id,
            'salon_id' => $salonId,
            'role' => $role->value,
            'name' => $name,
            'email' => $email ?? Str::slug($name, '.').'@'.$tenant->slug.'.test',
            'password' => $demo ? $this->password : Hash::make(Str::password(32)),
            'is_demo' => $demo,
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);
    }

    private function history(Tenant $tenant, int $clientsPerSalon): void
    {
        $salons = DB::table('salons')->where('tenant_id', $tenant->id)->get();
        $offers = DB::table('salon_services')->join('services', 'services.id', '=', 'salon_services.service_id')
            ->where('salon_services.tenant_id', $tenant->id)
            ->get(['salon_services.salon_id', 'salon_services.service_id', 'salon_services.price_grosz', 'salon_services.duration_minutes', 'services.category'])
            ->groupBy('salon_id');
        $consumables = DB::table('service_consumables')->where('tenant_id', $tenant->id)->get()->groupBy('service_id');
        $products = DB::table('products')->where('tenant_id', $tenant->id)->get()->keyBy('id');
        $owner = (int) DB::table('users')->where('tenant_id', $tenant->id)->where('role', Role::Owner->value)->value('id');

        foreach ($salons as $salon) {
            $clientIds = $this->clients($tenant, (int) $salon->id, $clientsPerSalon);
            $stylists = DB::table('users')->where('salon_id', $salon->id)->where('role', Role::Stylist->value)->pluck('id')->all();
            $visits = $this->visits($tenant, $salon, $stylists, $clientIds, $offers[$salon->id]->all());
            $this->stock($tenant, (int) $salon->id, $visits, $consumables, $products, $owner);
            $this->sentReminders($tenant, $salon, $visits);
        }
        $this->lowStockNotes($tenant);
    }

    /** @return list<int> */
    private function clients(Tenant $tenant, int $salonId, int $count): array
    {
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $female = mt_rand(1, 100) <= 78;
            $first = $female ? fake()->firstNameFemale() : fake()->firstNameMale();
            $last = fake()->lastName($female ? 'female' : 'male');
            $hasPhone = mt_rand(1, 100) <= 92;
            $rows[] = [
                'tenant_id' => $tenant->id, 'salon_id' => $salonId, 'first_name' => $first, 'last_name' => $last,
                // 5xx/6xx/7xx/8xx prefixes are mobile in Poland; these numbers are generated, not real people.
                'phone' => $hasPhone ? '+48'.mt_rand(5, 8).fake()->numerify('########') : null,
                'email' => mt_rand(1, 100) <= 70 ? Str::slug($first.'.'.$last, '.').mt_rand(1, 99).'@example.test' : null,
                'sms_consent' => $hasPhone && mt_rand(1, 100) <= 85,
                'notes' => mt_rand(1, 100) <= 15 ? fake()->randomElement(['Wrażliwa skóra głowy, bez amoniaku.', 'Lubi krótkie rozmowy.', 'Kolor 7.1 + 6% (ostatnio).', 'Zawsze z kawą bez cukru.', 'Przychodzi z córką.']) : null,
                'created_at' => $this->now->subWeeks(self::WEEKS_BACK + 4), 'updated_at' => $this->now,
            ];
        }
        DB::table('clients')->insert($rows);

        return DB::table('clients')->where('salon_id', $salonId)->pluck('id')->all();
    }

    /**
     * Fills each stylist's days from opening time with visits and short gaps. Sequential per stylist, so the
     * exclusion constraint is satisfied by construction.
     *
     * @param  list<int>  $stylists
     * @param  list<int>  $clientIds
     * @param  list<object>  $offers
     * @return list<array<string, mixed>>
     */
    private function visits(Tenant $tenant, object $salon, array $stylists, array $clientIds, array $offers): array
    {
        $hours = json_decode($salon->opening_hours, true);
        $weights = ['Strzyżenie' => 40, 'Koloryzacja' => 30, 'Stylizacja' => 15, 'Pielęgnacja' => 15];
        $rows = [];
        $from = $this->now->startOfDay()->subWeeks(self::WEEKS_BACK);
        $to = $this->now->startOfDay()->addWeeks(self::WEEKS_AHEAD);
        $personaId = (int) DB::table('users')->where('email', DemoPersona::Stylist->email())->value('id');

        for ($day = $from; $day <= $to; $day = $day->addDay()) {
            $open = $hours[(string) $day->isoWeekday()] ?? $hours[$day->isoWeekday()] ?? null;
            if ($open === null) {
                continue;
            }
            $closeAt = $day->setTimeFromTimeString($open[1]);
            $isFuture = $day > $this->now->startOfDay();
            foreach ($stylists as $stylistId) {
                $persona = (int) $stylistId === $personaId;
                // Each stylist has one day off a week, on a different weekday. The demo persona works every open
                // day, so "Mój dzień" is never empty on a day the salon is open.
                if (! $persona && (($stylistId + $day->isoWeekday()) % 6) === 0) {
                    continue;
                }
                $placed = 0;
                $cursor = $day->setTimeFromTimeString($open[0])->addMinutes(15 * mt_rand(0, 3));
                // Further ahead the calendar is emptier, as in a real salon.
                $fill = $isFuture ? max(30, 85 - 4 * (int) $this->now->startOfDay()->diffInDays($day)) : 82;
                while (true) {
                    $offer = $this->pickOffer($offers, $weights);
                    $end = $cursor->addMinutes($offer->duration_minutes);
                    if ($end > $closeAt) {
                        break;
                    }
                    if (mt_rand(1, 100) <= $fill || ($persona && $placed === 0)) {
                        $rows[] = $this->visitRow($tenant, $salon, (int) $stylistId, $clientIds[array_rand($clientIds)], $offer, $cursor, $end);
                        $cursor = $end;
                        $placed++;
                    }
                    $cursor = $cursor->addMinutes(15 * mt_rand(0, 2));
                }
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('appointments')->insert($chunk);
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    private function visitRow(Tenant $tenant, object $salon, int $stylistId, int $clientId, object $offer, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $roll = mt_rand(1, 100);
        $status = match (true) {
            $start >= $this->now => $roll <= 3 ? 'cancelled' : 'booked',
            $end > $this->now => 'booked',
            $roll <= 6 => 'cancelled',
            $roll <= 10 => 'no_show',
            default => 'completed',
        };

        return [
            'tenant_id' => $tenant->id, 'salon_id' => $salon->id, 'stylist_id' => $stylistId, 'client_id' => $clientId,
            'service_id' => $offer->service_id, 'starts_at' => $start, 'ends_at' => $end, 'price_grosz' => $offer->price_grosz,
            'status' => $status, 'notes' => null, 'created_by' => null,
            // Past visits were reminded already; upcoming ones wait for the scheduler, so the SMS outbox fills live.
            'reminder_claimed_at' => $start < $this->now ? $start->subDay() : null,
            'created_at' => $start->subDays(mt_rand(2, 20)), 'updated_at' => $start,
        ];
    }

    /**
     * @param  list<object>  $offers
     * @param  array<string, int>  $weights  category => share of visits
     */
    private function pickOffer(array $offers, array $weights): object
    {
        $roll = mt_rand(1, array_sum($weights));
        $category = array_key_last($weights);
        foreach ($weights as $name => $weight) {
            if ($roll <= $weight) {
                $category = $name;
                break;
            }
            $roll -= $weight;
        }
        $pool = array_values(array_filter($offers, fn ($o) => $o->category === $category && $o->price_grosz > 0));

        return $pool[array_rand($pool)];
    }

    /**
     * Builds the ledger in time order: an opening delivery, deliveries every other Monday, usage of every completed
     * visit, and retail sales. Balances are carried in memory and never go below zero, like Stockroom does.
     *
     * @param  list<array<string, mixed>>  $visits
     * @param  Collection<int|string, Collection<int, \stdClass>>  $consumables  keyed by service id
     * @param  Collection<int|string, \stdClass>  $products  keyed by product id
     */
    private function stock(Tenant $tenant, int $salonId, array $visits, Collection $consumables, Collection $products, int $owner): void
    {
        $events = [];
        $start = $this->now->startOfDay()->subWeeks(self::WEEKS_BACK)->subDay()->setTime(8, 0);
        foreach ($products as $product) {
            $isRetail = $product->retail_price_grosz !== null;
            $opening = $isRetail ? mt_rand(8, 16) : ($product->unit === 'g' ? 2000 : 3000);
            $events[] = [$start, $product->id, 'delivery', $opening, null, 'Stan początkowy'];
            for ($w = 2; $w < self::WEEKS_BACK; $w += 2) {
                $events[] = [$start->addWeeks($w)->startOfWeek()->setTime(8, 30), $product->id, 'delivery', $isRetail ? mt_rand(4, 8) : ($product->unit === 'g' ? 1500 : 2000), null, 'Dostawa hurtowni'];
            }
            if ($isRetail) {
                for ($d = 1; $d < self::WEEKS_BACK * 7; $d += mt_rand(1, 4)) {
                    $events[] = [$start->addDays($d)->setTime(mt_rand(10, 18), 0), $product->id, 'sale', 1, null, null];
                }
            }
        }
        foreach ($visits as $visit) {
            if ($visit['status'] !== 'completed') {
                continue;
            }
            foreach ($consumables[$visit['service_id']] ?? [] as $c) {
                $events[] = [$visit['ends_at'], $c->product_id, 'usage', $c->quantity, $visit, null];
            }
        }
        usort($events, fn ($a, $b) => $a[0] <=> $b[0]);

        $appointmentIds = DB::table('appointments')->where('salon_id', $salonId)->where('status', 'completed')
            ->get(['id', 'stylist_id', 'starts_at'])
            ->mapWithKeys(fn ($a) => [$a->stylist_id.'|'.CarbonImmutable::parse($a->starts_at)->getTimestamp() => $a->id]);

        $balance = [];
        $rows = [];
        foreach ($events as [$at, $productId, $type, $quantity, $visit, $note]) {
            $before = $balance[$productId] ?? 0;
            $change = $type === 'delivery' ? $quantity : -min($quantity, $before);
            if ($change === 0) {
                continue;
            }
            $balance[$productId] = $before + $change;
            $rows[] = [
                'tenant_id' => $tenant->id, 'salon_id' => $salonId, 'product_id' => $productId, 'type' => $type,
                'quantity_change' => $change, 'balance_after' => $balance[$productId], 'unit_cost_grosz' => $products[$productId]->unit_cost_grosz,
                'transfer_id' => null,
                'appointment_id' => $visit === null ? null : $appointmentIds[$visit['stylist_id'].'|'.$visit['starts_at']->getTimestamp()] ?? null,
                'user_id' => $type === 'usage' ? ($visit['stylist_id'] ?? null) : $owner, 'note' => $note, 'created_at' => $at,
            ];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('stock_movements')->insert($chunk);
        }
        foreach ($products as $product) {
            $isRetail = $product->retail_price_grosz !== null;
            DB::table('stock_levels')->insert([
                'tenant_id' => $tenant->id, 'salon_id' => $salonId, 'product_id' => $product->id,
                'quantity' => $balance[$product->id] ?? 0,
                'low_stock_threshold' => $isRetail ? 3 : ($product->unit === 'g' ? 400 : 500),
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }
    }

    /** @param list<array<string, mixed>> $visits */
    private function sentReminders(Tenant $tenant, object $salon, array $visits): void
    {
        $consenting = DB::table('clients')->where('salon_id', $salon->id)->where('sms_consent', true)->pluck('phone', 'id');
        $since = $this->now->subDays(6)->startOfDay();
        $rows = [];
        foreach ($visits as $visit) {
            if ($visit['starts_at'] < $since || $visit['starts_at'] > $this->now || ! isset($consenting[$visit['client_id']])) {
                continue;
            }
            $sentAt = $visit['starts_at']->subDay();
            $rows[] = [
                'tenant_id' => $tenant->id, 'salon_id' => $salon->id, 'appointment_id' => null, 'kind' => 'reminder',
                'to' => $consenting[$visit['client_id']],
                'body' => ReminderPolicy::text($salon->name, $visit['starts_at']->toDateTimeImmutable(), $this->serviceName($visit['service_id'])),
                'parts' => 2, 'gateway' => 'sandbox', 'status' => 'sent', 'provider_id' => 'sandbox-seed-'.mt_rand(100000, 999999),
                'sent_at' => $sentAt, 'created_at' => $sentAt, 'updated_at' => $sentAt,
            ];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sms_messages')->insert($chunk);
        }
    }

    /** @var array<int, string> */
    private array $serviceNames = [];

    private function serviceName(int $serviceId): string
    {
        return $this->serviceNames[$serviceId] ??= (string) DB::table('services')->where('id', $serviceId)->value('name');
    }

    /** One unread note per low item for the owner, so the bell has something to show after a reset. */
    private function lowStockNotes(Tenant $tenant): void
    {
        $owner = User::query()->where('tenant_id', $tenant->id)->where('role', Role::Owner->value)->first();
        $low = DB::table('stock_levels')
            ->join('products', 'products.id', '=', 'stock_levels.product_id')
            ->join('salons', 'salons.id', '=', 'stock_levels.salon_id')
            ->where('stock_levels.tenant_id', $tenant->id)
            ->whereColumn('stock_levels.quantity', '<=', 'stock_levels.low_stock_threshold')
            ->limit(3)
            ->get(['products.name', 'products.unit', 'salons.name as salon', 'stock_levels.quantity', 'stock_levels.salon_id']);
        foreach ($low as $item) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(), 'type' => LowStockNotification::class,
                'notifiable_type' => User::class, 'notifiable_id' => $owner?->id,
                'data' => json_encode(['kind' => 'low_stock', 'text' => "Kończy się {$item->name} w salonie {$item->salon}: zostało {$item->quantity} {$item->unit}.", 'url' => '/magazyn?salon='.$item->salon_id]),
                'read_at' => null, 'created_at' => $this->now->subHours(mt_rand(1, 20)), 'updated_at' => $this->now,
            ]);
        }
    }
}
