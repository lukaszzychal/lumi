<?php

namespace Tests\Support;

use App\Domain\Access\Role;
use App\Domain\Billing\Plan;
use App\Models\Client;
use App\Models\Product;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Database\Factories\SalonFactory;

/**
 * A small chain for tests: two salons, one person per role, one service, a client and a product.
 * Built in system mode, like the seeder.
 */
final class DemoChain
{
    public Tenant $tenant;

    public Salon $salon;

    public Salon $otherSalon;

    public User $owner;

    public User $manager;

    public User $stylist;

    public User $reception;

    public User $otherStylist;

    public SalonService $offer;

    public Client $client;

    public Product $product;

    public static function create(Plan $plan = Plan::Chain): self
    {
        return app(TenantContext::class)->runAsSystem(function () use ($plan): self {
            $c = new self;
            $c->tenant = Tenant::factory()->plan($plan)->create();
            $c->salon = Salon::factory()->openDaily()->create(['tenant_id' => $c->tenant->id]);
            $c->otherSalon = Salon::factory()->create(['tenant_id' => $c->tenant->id, 'opening_hours' => SalonFactory::standardHours()]);
            $c->owner = User::factory()->ownerOf($c->tenant)->create();
            $c->manager = User::factory()->inSalon($c->salon, Role::Manager)->create();
            $c->stylist = User::factory()->inSalon($c->salon, Role::Stylist)->create();
            $c->reception = User::factory()->inSalon($c->salon, Role::Reception)->create();
            $c->otherStylist = User::factory()->inSalon($c->otherSalon, Role::Stylist)->create();
            $c->offer = SalonService::factory()->offering($c->salon)->create();
            SalonService::factory()->offering($c->otherSalon, $c->offer->service)->create();
            $c->client = Client::factory()->of($c->salon)->create();
            $c->product = Product::factory()->create(['tenant_id' => $c->tenant->id]);

            return $c;
        });
    }

    public function user(Role $role): User
    {
        return match ($role) {
            Role::Owner => $this->owner,
            Role::Manager => $this->manager,
            Role::Stylist => $this->stylist,
            Role::Reception => $this->reception,
        };
    }
}
