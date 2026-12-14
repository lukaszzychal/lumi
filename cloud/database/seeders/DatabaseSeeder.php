<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seeding writes every chain, so it runs as system code.
        app(TenantContext::class)->runAsSystem(function (): void {
            $this->call([PlatformSeeder::class, DemoChainSeeder::class, PlatformCustomersSeeder::class]);
        });
    }
}
