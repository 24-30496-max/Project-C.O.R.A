<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 15)->nullable()->after('email');   // 639XXXXXXXXX, entered by the user in their profile
            $table->boolean('sms_alerts')->default(false)->after('phone');
        });

        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('alert_code', 24)->nullable()->index();
            $table->string('kind', 12)->default('alert');          // alert | test
            $table->string('number_masked', 20);                    // never the full number
            $table->string('status', 10);                           // sent | failed | skipped
            $table->string('provider_id', 40)->nullable();
            $table->string('error', 200)->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'sms_alerts']);
        });
    }
};
