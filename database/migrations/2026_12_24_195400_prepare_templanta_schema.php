<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('templates')) {
            Schema::create('templates', function (Blueprint $table) {
                $table->string('id', 64)->primary();
                $table->string('slug', 120)->unique();
                $table->string('title');
                $table->text('description');
                $table->string('category', 40)->index('templates_category_idx');
                $table->string('status', 20)->index('templates_status_idx');
                $table->integer('version');
                $table->string('owner_id', 64);
                $table->json('schema_json');
                $table->dateTime('created_at');
                $table->dateTime('updated_at');
            });
        }

        if (! Schema::hasTable('responses')) {
            Schema::create('responses', function (Blueprint $table) {
                $table->string('id', 64)->primary();
                $table->string('template_id', 64);
                $table->integer('template_version');
                $table->char('token', 64)->unique();
                $table->string('status', 20);
                $table->json('answers_json');
                $table->dateTime('started_at');
                $table->dateTime('updated_at');
                $table->dateTime('submitted_at')->nullable();
                $table->string('locale', 8)->default('fr');

                $table->index('template_id', 'responses_template_idx');
                $table->index('status', 'responses_status_idx');
                $table->foreign('template_id', 'responses_template_fk')
                    ->references('id')
                    ->on('templates');
            });
        }

        if (! Schema::hasTable('webhook_events')) {
            Schema::create('webhook_events', function (Blueprint $table) {
                $table->string('id', 64)->primary();
                $table->string('template_id', 64);
                $table->string('event', 64);
                $table->json('payload_json');
                $table->dateTime('delivered_at')->nullable();
                $table->integer('attempts')->default(0);
                $table->dateTime('created_at');

                $table->index('template_id', 'webhook_events_template_idx');
                $table->foreign('template_id', 'webhook_events_template_fk')
                    ->references('id')
                    ->on('templates');
            });
        }

        if (! Schema::hasTable('templates')) {
            return;
        }

        DB::table('templates')->where('owner_id', 'local')->update(['owner_id' => 'system']);

        if (! Schema::hasIndex('templates', 'templates_owner_id_idx') && ! Schema::hasIndex('templates', ['owner_id'])) {
            Schema::table('templates', function (Blueprint $table) {
                $table->index('owner_id', 'templates_owner_id_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('templates') && Schema::hasIndex('templates', 'templates_owner_id_idx')) {
            Schema::table('templates', function (Blueprint $table) {
                $table->dropIndex('templates_owner_id_idx');
            });
        }
    }
};
