<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Outbox lines are claimed as "pending" before the gateway is called (ADR 0007). */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE sms_messages DROP CONSTRAINT sms_messages_status_check');
        DB::statement("ALTER TABLE sms_messages ADD CONSTRAINT sms_messages_status_check CHECK (status IN ('pending', 'sent', 'failed', 'over_limit'))");
    }

    public function down(): void
    {
        DB::statement("DELETE FROM sms_messages WHERE status = 'pending'");
        DB::statement('ALTER TABLE sms_messages DROP CONSTRAINT sms_messages_status_check');
        DB::statement("ALTER TABLE sms_messages ADD CONSTRAINT sms_messages_status_check CHECK (status IN ('sent', 'failed', 'over_limit'))");
    }
};
