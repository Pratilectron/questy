<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('responses') && ! Schema::hasColumn('responses', 'user_id')) {
            Schema::table('responses', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('session_id');
                $table->index(['user_id', 'template_id'], 'responses_user_template_idx');
            });
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'theme')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('theme', 32)->nullable()->after('password');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('responses') && Schema::hasColumn('responses', 'user_id')) {
            Schema::table('responses', function (Blueprint $table) {
                $table->dropIndex('responses_user_template_idx');
                $table->dropColumn('user_id');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'theme')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('theme');
            });
        }
    }
};
