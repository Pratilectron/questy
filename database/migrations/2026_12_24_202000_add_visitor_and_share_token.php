<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_sessions', function (Blueprint $table) {
            $table->string('visitor_key', 64)->nullable()->after('template_id');
            $table->index(['template_id', 'visitor_key']);
        });

        Schema::table('share_tokens', function (Blueprint $table) {
            $table->string('token', 64)->nullable()->unique()->after('template_id');
            $table->dateTime('expires_at')->nullable()->after('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('form_sessions', function (Blueprint $table) {
            $table->dropIndex(['template_id', 'visitor_key']);
            $table->dropColumn('visitor_key');
        });

        Schema::table('share_tokens', function (Blueprint $table) {
            $table->dropUnique(['token']);
            $table->dropColumn(['token', 'expires_at']);
        });
    }
};
