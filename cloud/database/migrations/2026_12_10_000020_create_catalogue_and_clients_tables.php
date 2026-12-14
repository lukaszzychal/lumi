<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category', 40);
            $table->timestampsTz();
            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'name']);
        });

        // Price and duration differ between salons of one chain (rent, team), so they live per salon.
        Schema::create('salon_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('salon_id');
            $table->unsignedBigInteger('service_id');
            $table->unsignedInteger('price_grosz');
            $table->unsignedSmallInteger('duration_minutes');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->unique(['salon_id', 'service_id']);
            $table->foreign(['tenant_id', 'salon_id'])->references(['tenant_id', 'id'])->on('salons')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'service_id'])->references(['tenant_id', 'id'])->on('services')->cascadeOnDelete();
        });
        DB::statement('ALTER TABLE salon_services ADD CONSTRAINT salon_services_duration_grid CHECK (duration_minutes > 0 AND duration_minutes % 15 = 0)');

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('salon_id');
            $table->string('first_name', 60);
            $table->string('last_name', 80);
            $table->string('phone', 16)->nullable();
            $table->string('email')->nullable();
            $table->boolean('sms_consent')->default(false);
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'salon_id', 'last_name']);
            $table->foreign(['tenant_id', 'salon_id'])->references(['tenant_id', 'id'])->on('salons');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
        Schema::dropIfExists('salon_services');
        Schema::dropIfExists('services');
    }
};
