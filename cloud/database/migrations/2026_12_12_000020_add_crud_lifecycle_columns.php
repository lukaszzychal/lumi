<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lifecycle columns for full CRUD: records that history points at are archived, closed or anonymised
 * instead of deleted, and service categories become a list of their own.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Categories are named rows, so an empty one can exist, be renamed (cascading to services) and removed.
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->timestampsTz();
            $table->unique(['tenant_id', 'name']);
        });
        DB::statement('INSERT INTO service_categories (tenant_id, name, created_at, updated_at) SELECT DISTINCT tenant_id, category, now(), now() FROM services');
        DB::statement(<<<'SQL'
            ALTER TABLE services ADD CONSTRAINT services_category_fk FOREIGN KEY (tenant_id, category)
            REFERENCES service_categories (tenant_id, name) ON UPDATE CASCADE ON DELETE RESTRICT
        SQL);

        Schema::table('products', function (Blueprint $table) {
            $table->string('category', 40)->default('Inne');
            $table->timestampTz('archived_at')->nullable();
        });
        // A closed salon keeps its visits and stock history but leaves calendars, booking and plan counts.
        Schema::table('salons', function (Blueprint $table) {
            $table->timestampTz('closed_at')->nullable();
            $table->boolean('is_demo')->default(false);
        });
        // GDPR erasure for clients with visits: personal data goes, the visits (revenue, reports) stay.
        Schema::table('clients', function (Blueprint $table) {
            $table->timestampTz('anonymised_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('clients', fn (Blueprint $table) => $table->dropColumn('anonymised_at'));
        Schema::table('salons', fn (Blueprint $table) => $table->dropColumn(['closed_at', 'is_demo']));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['category', 'archived_at']));
        DB::statement('ALTER TABLE services DROP CONSTRAINT services_category_fk');
        Schema::dropIfExists('service_categories');
    }
};
