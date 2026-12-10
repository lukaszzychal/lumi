<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('salon_id')->nullable();
            $table->unsignedBigInteger('appointment_id')->nullable();
            $table->string('kind', 16);
            $table->string('to', 16);
            $table->text('body');
            $table->unsignedSmallInteger('parts');
            $table->string('gateway', 16);
            $table->string('status', 16);
            $table->string('provider_id')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampsTz();
            $table->index(['tenant_id', 'created_at']);
            $table->foreign(['tenant_id', 'salon_id'])->references(['tenant_id', 'id'])->on('salons');
            $table->foreign(['tenant_id', 'appointment_id'])->references(['tenant_id', 'id'])->on('appointments')->cascadeOnDelete();
        });
        // Second guard behind the claim: one reminder per visit, even if two workers got the same job.
        DB::statement("CREATE UNIQUE INDEX sms_messages_one_reminder ON sms_messages (appointment_id) WHERE kind = 'reminder'");
        DB::statement("ALTER TABLE sms_messages ADD CONSTRAINT sms_messages_status_check CHECK (status IN ('sent', 'failed', 'over_limit'))");

        Schema::create('report_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('salon_id')->nullable();
            $table->string('kind', 24);
            $table->date('period_from');
            $table->date('period_to');
            $table->string('status', 12)->default('queued');
            $table->string('path')->nullable();
            $table->unsignedInteger('row_count')->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->timestampsTz();
            $table->index(['tenant_id', 'user_id']);
            $table->foreign(['tenant_id', 'salon_id'])->references(['tenant_id', 'id'])->on('salons');
        });

        // Laravel Cashier, keyed by the chain (tenant) instead of a user.
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('stripe_id')->unique();
            $table->string('stripe_status');
            $table->string('stripe_price')->nullable();
            $table->integer('quantity')->nullable();
            $table->timestampTz('trial_ends_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->timestampsTz();
            $table->index(['tenant_id', 'stripe_status']);
        });

        Schema::create('subscription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('stripe_id')->unique();
            $table->string('stripe_product');
            $table->string('stripe_price');
            $table->string('meter_id')->nullable();
            $table->integer('quantity')->nullable();
            $table->string('meter_event_name')->nullable();
            $table->timestampsTz();
            $table->index(['subscription_id', 'stripe_price']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_items');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('report_exports');
        Schema::dropIfExists('sms_messages');
    }
};
