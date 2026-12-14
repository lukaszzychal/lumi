<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('brand', 60);
            $table->string('sku', 40);
            $table->string('unit', 8);
            $table->unsignedInteger('unit_cost_grosz');
            $table->unsignedInteger('retail_price_grosz')->nullable();
            $table->timestampsTz();
            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'sku']);
        });
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_unit_check CHECK (unit IN ('ml', 'g', 'szt'))");

        // What a service uses up, e.g. 60 ml of colour per colouring; completing a visit writes these as usage.
        Schema::create('service_consumables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('quantity');
            $table->unique(['service_id', 'product_id']);
            $table->foreign(['tenant_id', 'service_id'])->references(['tenant_id', 'id'])->on('services')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'product_id'])->references(['tenant_id', 'id'])->on('products')->cascadeOnDelete();
        });

        // Current balance per salon and product: a projection of the ledger, locked with FOR UPDATE on every change.
        Schema::create('stock_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained();
            $table->unsignedBigInteger('salon_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(0);
            $table->timestampsTz();
            $table->unique(['salon_id', 'product_id']);
            $table->unique(['tenant_id', 'id']);
            $table->foreign(['tenant_id', 'salon_id'])->references(['tenant_id', 'id'])->on('salons');
            $table->foreign(['tenant_id', 'product_id'])->references(['tenant_id', 'id'])->on('products');
        });
        DB::statement('ALTER TABLE stock_levels ADD CONSTRAINT stock_levels_never_negative CHECK (quantity >= 0)');

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained();
            $table->unsignedBigInteger('salon_id');
            $table->unsignedBigInteger('product_id');
            $table->string('type', 16);
            $table->integer('quantity_change');
            $table->integer('balance_after');
            $table->unsignedInteger('unit_cost_grosz');
            $table->uuid('transfer_id')->nullable()->index();
            $table->unsignedBigInteger('appointment_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('note', 200)->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['tenant_id', 'salon_id', 'created_at']);
            $table->index(['tenant_id', 'product_id']);
            $table->foreign(['tenant_id', 'salon_id'])->references(['tenant_id', 'id'])->on('salons');
            $table->foreign(['tenant_id', 'product_id'])->references(['tenant_id', 'id'])->on('products');
            $table->foreign(['tenant_id', 'appointment_id'])->references(['tenant_id', 'id'])->on('appointments');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
        // A visit's consumables are written once, whatever happens to the request that completes it.
        DB::statement("CREATE UNIQUE INDEX stock_movements_usage_once ON stock_movements (appointment_id, product_id) WHERE type = 'usage' AND appointment_id IS NOT NULL");
        DB::statement(<<<'SQL'
            ALTER TABLE stock_movements
              ADD CONSTRAINT stock_movements_type_check CHECK (type IN ('delivery', 'usage', 'sale', 'transfer_out', 'transfer_in', 'correction')),
              ADD CONSTRAINT stock_movements_balance_check CHECK (balance_after >= 0)
        SQL);

        // Append-only ledger: history is corrected with a new line (stock-take), never edited.
        // OR REPLACE: migrate:fresh drops tables but keeps functions.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION stock_movements_append_only() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
              RAISE EXCEPTION 'stock_movements is append-only (% refused)', TG_OP USING ERRCODE = 'P0001';
            END $$;
            CREATE TRIGGER stock_movements_no_update_delete
              BEFORE UPDATE OR DELETE ON stock_movements
              FOR EACH ROW EXECUTE FUNCTION stock_movements_append_only();
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        DB::unprepared('DROP FUNCTION IF EXISTS stock_movements_append_only()');
        Schema::dropIfExists('stock_levels');
        Schema::dropIfExists('service_consumables');
        Schema::dropIfExists('products');
    }
};
