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
            if (Schema::hasColumn('users', 'staff_requested_at')) {
                $table->dropColumn('staff_requested_at');
            }
            $table->string('role', 16)->default('staff')->change();
            $table->boolean('is_approved')->default(false)->change();
        });

        DB::table('users')
            ->where('role', 'public')
            ->update(['role' => 'staff', 'is_approved' => false]);

        Schema::dropIfExists('demo_passes');

        Schema::table('testimonials', function (Blueprint $table) {
            if (! Schema::hasColumn('testimonials', 'author_name')) {
                $table->string('author_name', 100)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('testimonials', 'author_email')) {
                $table->string('author_email', 150)->nullable()->after('author_name');
            }
            if (! Schema::hasColumn('testimonials', 'author_role')) {
                $table->string('author_role', 60)->nullable()->after('author_email');
            }
            if (! Schema::hasColumn('testimonials', 'is_approved')) {
                $table->boolean('is_approved')->default(false)->after('status');
            }
        });

        DB::table('testimonials')
            ->where('status', 'approved')
            ->update(['is_approved' => true]);
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $cols = array_filter(
                ['author_name', 'author_email', 'author_role', 'is_approved'],
                fn (string $col) => Schema::hasColumn('testimonials', $col)
            );
            if ($cols !== []) {
                $table->dropColumn(array_values($cols));
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 16)->default('public')->change();
            $table->boolean('is_approved')->default(true)->change();
            if (! Schema::hasColumn('users', 'staff_requested_at')) {
                $table->timestamp('staff_requested_at')->nullable()->after('is_approved');
            }
        });
    }
};
