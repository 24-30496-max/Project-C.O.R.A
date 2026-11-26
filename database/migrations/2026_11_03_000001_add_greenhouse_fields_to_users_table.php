<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // owner = Owner/Admin, staff = Farm Staff. Dashboard access also needs is_approved = true.
            $table->string('role', 16)->default('staff')->after('password')->index();
            $table->boolean('is_approved')->default(false)->after('role');
            $table->json('preferences')->nullable()->after('is_approved');
            $table->timestamp('last_login_at')->nullable()->after('preferences');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_approved', 'preferences', 'last_login_at']);
        });
    }
};
