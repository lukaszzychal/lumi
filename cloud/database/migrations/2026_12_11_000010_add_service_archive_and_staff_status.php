<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Archived services leave the booking form but stay referenced by past visits and reports.
        Schema::table('services', function (Blueprint $table) {
            $table->timestampTz('archived_at')->nullable();
        });
        // Inactive people keep their history (visits, stock movements) but cannot log in or take visits.
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->string('phone', 16)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'phone']);
        });
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });
    }
};
