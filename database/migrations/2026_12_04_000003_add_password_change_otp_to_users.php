<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('password_change_otp_hash')->nullable()->after('remember_token');
            $table->timestamp('password_change_otp_expires_at')->nullable()->after('password_change_otp_hash');
            $table->timestamp('password_change_otp_sent_at')->nullable()->after('password_change_otp_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['password_change_otp_hash', 'password_change_otp_expires_at', 'password_change_otp_sent_at']);
        });
    }
};
