<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('salon_id');
            $table->unsignedBigInteger('stylist_id');
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('service_id');
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->unsignedInteger('price_grosz');
            $table->string('status', 16)->default('booked');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestampTz('reminder_claimed_at')->nullable();
            $table->timestampsTz();
            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'salon_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
            $table->foreign(['tenant_id', 'salon_id'])->references(['tenant_id', 'id'])->on('salons');
            $table->foreign(['tenant_id', 'stylist_id'])->references(['tenant_id', 'id'])->on('users');
            $table->foreign(['tenant_id', 'client_id'])->references(['tenant_id', 'id'])->on('clients');
            $table->foreign(['tenant_id', 'service_id'])->references(['tenant_id', 'id'])->on('services');
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });

        // The database, not the application, guarantees one client per chair at a time: two overlapping
        // half-open ranges for the same stylist cannot both exist, however many requests race.
        DB::statement(<<<'SQL'
            ALTER TABLE appointments
              ADD CONSTRAINT appointments_status_check CHECK (status IN ('booked', 'completed', 'cancelled', 'no_show')),
              ADD CONSTRAINT appointments_range_check CHECK (ends_at > starts_at),
              ADD CONSTRAINT appointments_no_double_booking EXCLUDE USING gist (
                stylist_id WITH =,
                tstzrange(starts_at, ends_at, '[)') WITH &&
              ) WHERE (status <> 'cancelled')
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
