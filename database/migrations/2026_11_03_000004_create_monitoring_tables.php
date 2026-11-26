<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->uuid('view_token')->unique();
            $table->string('path', 250)->index();
            $table->string('route_name', 80)->nullable();
            $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->char('session_hash', 40)->nullable()->index();
            $table->char('ip_hash', 40)->nullable();
            $table->string('referrer', 250)->nullable();
            $table->string('user_agent', 250)->nullable();
            $table->string('device_type', 10)->default('desktop');
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            $table->timestamp('created_at')->index();
        });

        // Audit trail: who did what (logins, equipment overrides, setting changes, content edits).
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 64)->index();
            $table->string('description', 255);
            $table->json('meta')->nullable();
            $table->char('ip_hash', 40)->nullable();
            $table->timestamp('created_at')->index();
        });

        Schema::create('error_logs', function (Blueprint $table) {
            $table->id();
            $table->string('level', 16)->default('error');
            $table->string('exception', 191);
            $table->text('message');
            $table->string('file', 255)->nullable();
            $table->unsignedInteger('line')->nullable();
            $table->string('method', 8)->nullable();
            $table->string('url', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_logs');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('page_views');
    }
};
