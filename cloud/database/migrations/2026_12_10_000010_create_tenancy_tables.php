<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chains (tenants), their salons and the people who log in.
 * Every tenant-owned table gets UNIQUE (tenant_id, id), so children can point at a parent with a composite foreign key
 * and the database itself refuses a link between two chains.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('plan', 16)->default('start');
            $table->boolean('is_demo')->default(false);
            // Laravel Cashier customer columns: the chain pays, not a single user.
            $table->string('stripe_id')->nullable()->index();
            $table->string('pm_type')->nullable();
            $table->string('pm_last_four', 4)->nullable();
            $table->timestampTz('trial_ends_at')->nullable();
            $table->timestampsTz();
        });
        DB::statement("ALTER TABLE tenants ADD CONSTRAINT tenants_plan_check CHECK (plan IN ('start', 'salon', 'siec'))");

        Schema::create('salons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('street');
            $table->string('city');
            $table->string('phone', 20);
            $table->jsonb('opening_hours');
            $table->timestampsTz();
            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('salon_id')->nullable();
            $table->string('role', 16)->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_platform_admin')->default(false);
            // Public demo accounts: password and e-mail cannot be changed, the platform admin of the demo cannot write.
            $table->boolean('is_demo')->default(false);
            $table->rememberToken();
            $table->timestampsTz();
            $table->unique(['tenant_id', 'id']);
            $table->foreign(['tenant_id', 'salon_id'])->references(['tenant_id', 'id'])->on('salons');
        });
        DB::statement(<<<'SQL'
            ALTER TABLE users
              ADD CONSTRAINT users_role_check CHECK (role IN ('owner', 'manager', 'stylist', 'reception')),
              ADD CONSTRAINT users_member_or_admin CHECK (
                (is_platform_admin AND tenant_id IS NULL AND role IS NULL AND salon_id IS NULL)
                OR (NOT is_platform_admin AND tenant_id IS NOT NULL AND role IS NOT NULL)
              ),
              ADD CONSTRAINT users_salon_role CHECK (role IS NULL OR role = 'owner' OR salon_id IS NOT NULL)
        SQL);

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('salons');
        Schema::dropIfExists('tenants');
    }
};
