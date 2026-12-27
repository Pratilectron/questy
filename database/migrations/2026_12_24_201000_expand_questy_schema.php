<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->string('slug', 120)->nullable()->change();
            $table->json('published_schema_json')->nullable()->after('schema_json');
            $table->dateTime('published_at')->nullable()->after('published_schema_json');
            $table->unsignedSmallInteger('retention_months')->default(12)->after('published_at');
        });

        Schema::table('responses', function (Blueprint $table) {
            $table->text('consent_text')->nullable()->after('locale');
            $table->dateTime('consent_at')->nullable()->after('consent_text');
            $table->string('device_class', 16)->nullable()->after('consent_at');
            $table->string('country_code', 2)->nullable()->after('device_class');
            $table->string('session_id', 64)->nullable()->after('country_code');
            $table->boolean('is_preview')->default(false)->after('session_id');
        });

        Schema::table('webhook_events', function (Blueprint $table) {
            $table->string('endpoint_id', 64)->nullable()->after('template_id');
            $table->string('response_id', 64)->nullable()->after('endpoint_id');
            $table->dateTime('next_retry_at')->nullable()->after('attempts');
            $table->unsignedSmallInteger('last_status')->nullable()->after('next_retry_at');
            $table->text('last_error')->nullable()->after('last_status');
        });

        Schema::create('template_versions', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('template_id', 64);
            $table->unsignedInteger('version');
            $table->json('schema_json');
            $table->dateTime('created_at');
            $table->unique(['template_id', 'version']);
            $table->index('template_id');
        });

        Schema::create('share_tokens', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('template_id', 64);
            $table->string('token_hash', 64);
            $table->dateTime('created_at');
            $table->dateTime('revoked_at')->nullable();
            $table->index('template_id');
        });

        Schema::create('syntheses', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('response_id', 64)->unique();
            $table->string('template_id', 64);
            $table->json('payload_json');
            $table->dateTime('created_at');
            $table->index('template_id');
        });

        Schema::create('form_sessions', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('template_id', 64);
            $table->string('response_id', 64)->nullable();
            $table->string('device_class', 16)->nullable();
            $table->string('country_code', 2)->nullable();
            $table->boolean('is_preview')->default(false);
            $table->dateTime('viewed_at');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->string('last_question_id', 64)->nullable();
            $table->index(['template_id', 'viewed_at']);
        });

        Schema::create('form_events', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('session_id', 64);
            $table->string('template_id', 64);
            $table->string('type', 32);
            $table->string('question_id', 64)->nullable();
            $table->dateTime('created_at');
            $table->index(['template_id', 'type']);
            $table->index('session_id');
        });

        Schema::create('webhook_endpoints', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('template_id', 64)->unique();
            $table->string('url', 500);
            $table->string('secret', 64);
            $table->boolean('enabled')->default(true);
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
        });

        if (Schema::hasTable('templates') && DB::table('templates')->where('owner_id', 'system')->exists()) {
            foreach (DB::table('templates')->where('owner_id', 'system')->get() as $row) {
                DB::table('template_versions')->insert([
                    'id' => 'ver_'.$row->id.'_'.$row->version,
                    'template_id' => $row->id,
                    'version' => $row->version,
                    'schema_json' => $row->schema_json,
                    'created_at' => $row->updated_at,
                ]);
                DB::table('templates')->where('id', $row->id)->update([
                    'published_schema_json' => $row->schema_json,
                    'published_at' => $row->updated_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_endpoints');
        Schema::dropIfExists('form_events');
        Schema::dropIfExists('form_sessions');
        Schema::dropIfExists('syntheses');
        Schema::dropIfExists('share_tokens');
        Schema::dropIfExists('template_versions');
    }
};
