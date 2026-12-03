<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 16)->default('public')->change();
            $table->boolean('is_approved')->default(true)->change();
            $table->timestamp('staff_requested_at')->nullable()->after('is_approved');
        });

        // Preserve any existing unapproved staff accounts in the pending approval queue.
        DB::table('users')
            ->where('role', 'staff')
            ->where('is_approved', false)
            ->whereNull('staff_requested_at')
            ->update(['staff_requested_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('staff_requested_at');
            $table->string('role', 16)->default('staff')->change();
            $table->boolean('is_approved')->default(false)->change();
        });
    }
};
