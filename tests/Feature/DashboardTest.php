<?php

namespace Tests\Feature;

use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_aggregates_responses_activity_and_models(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        Template::query()->create([
            'id' => 'tpl_model',
            'slug' => 'modele-test',
            'title' => 'Modèle de test',
            'description' => 'Un modèle système.',
            'category' => 'satisfaction',
            'status' => 'publie',
            'version' => 1,
            'owner_id' => 'system',
            'schema_json' => [
                'settings' => [],
                'questions' => [
                    ['id' => 'q_1', 'type' => 'texte_court', 'label' => 'Votre nom', 'required' => true],
                    ['id' => 'q_2', 'type' => 'echelle', 'label' => 'Votre note', 'required' => false],
                ],
            ],
        ]);

        $mine = Template::query()->create([
            'id' => 'tpl_mine',
            'slug' => 'mon-sondage',
            'title' => 'Mon sondage',
            'description' => 'Sondage publié.',
            'category' => 'satisfaction',
            'status' => 'publie',
            'version' => 1,
            'owner_id' => (string) $owner->id,
            'schema_json' => [
                'settings' => [],
                'questions' => [
                    ['id' => 'q_1', 'type' => 'texte_court', 'label' => 'Votre nom', 'required' => true],
                ],
            ],
            'published_schema_json' => [
                'settings' => [],
                'questions' => [
                    ['id' => 'q_1', 'type' => 'texte_court', 'label' => 'Votre nom', 'required' => true],
                ],
            ],
            'published_at' => now(),
        ]);

        $draft = Template::query()->create([
            'id' => 'tpl_draft',
            'slug' => null,
            'title' => 'Brouillon',
            'description' => 'Pas encore publié.',
            'category' => 'interne',
            'status' => 'brouillon',
            'version' => 1,
            'owner_id' => (string) $owner->id,
            'schema_json' => ['settings' => [], 'questions' => []],
        ]);

        Template::query()->create([
            'id' => 'tpl_other',
            'slug' => 'autre',
            'title' => 'Chez un autre',
            'description' => 'Ne doit pas apparaître.',
            'category' => 'satisfaction',
            'status' => 'publie',
            'version' => 1,
            'owner_id' => (string) $other->id,
            'schema_json' => ['settings' => [], 'questions' => []],
        ]);

        $now = now();
        DB::table('responses')->insert([
            [
                'id' => 'rsp_a1',
                'template_id' => $mine->id,
                'template_version' => 1,
                'token' => str_repeat('a', 64),
                'status' => 'soumise',
                'answers_json' => json_encode(['q_1' => 'Alice']),
                'started_at' => $now->copy()->subHours(3)->toDateTimeString(),
                'updated_at' => $now->copy()->subHours(2)->toDateTimeString(),
                'submitted_at' => $now->copy()->subHours(2)->toDateTimeString(),
                'locale' => 'fr',
                'is_preview' => false,
                'device_class' => 'bureau',
            ],
            [
                'id' => 'rsp_b2',
                'template_id' => $mine->id,
                'template_version' => 1,
                'token' => str_repeat('b', 64),
                'status' => 'soumise',
                'answers_json' => json_encode(['q_1' => 'Bob']),
                'started_at' => $now->copy()->subDays(3)->toDateTimeString(),
                'updated_at' => $now->copy()->subDays(3)->toDateTimeString(),
                'submitted_at' => $now->copy()->subDays(3)->toDateTimeString(),
                'locale' => 'fr',
                'is_preview' => false,
                'device_class' => 'mobile',
            ],
            [
                'id' => 'rsp_preview',
                'template_id' => $mine->id,
                'template_version' => 1,
                'token' => str_repeat('c', 64),
                'status' => 'soumise',
                'answers_json' => json_encode(['q_1' => 'Test']),
                'started_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
                'submitted_at' => $now->toDateTimeString(),
                'locale' => 'fr',
                'is_preview' => true,
                'device_class' => 'bureau',
            ],
        ]);

        DB::table('form_sessions')->insert([
            [
                'id' => 'ses_1',
                'template_id' => $mine->id,
                'visitor_key' => 'visitor1',
                'response_id' => 'rsp_a1',
                'device_class' => 'bureau',
                'is_preview' => false,
                'viewed_at' => $now->copy()->subHours(3)->toDateTimeString(),
                'started_at' => $now->copy()->subHours(3)->toDateTimeString(),
                'submitted_at' => $now->copy()->subHours(2)->toDateTimeString(),
            ],
            [
                'id' => 'ses_2',
                'template_id' => $mine->id,
                'visitor_key' => 'visitor2',
                'response_id' => null,
                'device_class' => 'mobile',
                'is_preview' => false,
                'viewed_at' => $now->copy()->subDays(3)->toDateTimeString(),
                'started_at' => $now->copy()->subDays(3)->toDateTimeString(),
                'submitted_at' => null,
            ],
            [
                'id' => 'ses_preview',
                'template_id' => $mine->id,
                'visitor_key' => 'visitor3',
                'response_id' => null,
                'device_class' => 'bureau',
                'is_preview' => true,
                'viewed_at' => $now->toDateTimeString(),
                'started_at' => $now->toDateTimeString(),
                'submitted_at' => null,
            ],
        ]);

        DB::table('webhook_events')->insert([
            [
                'id' => 'whe_1',
                'template_id' => $mine->id,
                'event' => 'response.submitted',
                'payload_json' => json_encode([]),
                'delivered_at' => null,
                'attempts' => 2,
                'created_at' => $now->copy()->subMinutes(30)->toDateTimeString(),
                'last_status' => 500,
                'last_error' => 'Server error',
                'endpoint_id' => null,
                'response_id' => 'rsp_a1',
            ],
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('questionnaires', 2)
                ->where('questionnaires', fn ($items) => collect($items)->firstWhere('id', 'tpl_mine')['responses'] === 2
                    && count(collect($items)->firstWhere('id', 'tpl_mine')['spark']) === 14
                    && array_sum(collect($items)->firstWhere('id', 'tpl_mine')['spark']) === 2
                    && collect($items)->firstWhere('id', 'tpl_mine')['publicUrl'] !== null
                    && collect($items)->firstWhere('id', 'tpl_draft')['publicUrl'] === null)
                ->where('summary.total', 2)
                ->where('summary.published', 1)
                ->where('summary.drafts', 1)
                ->where('summary.responses', 2)
                ->where('summary.responsesLast7', 2)
                ->where('summary.views30', 2)
                ->where('summary.uniqueVisitors30', 2)
                ->has('daily', 30)
                ->where('daily', fn ($days) => collect($days)->sum('responses') === 2 && collect($days)->sum('views') === 2)
                ->has('models', 1)
                ->where('models.0.id', 'tpl_model')
                ->has('models.0.questions', 2)
                ->where('activity', fn ($items) => collect($items)->contains('kind', 'response')
                    && collect($items)->contains('kind', 'webhook_error')
                    && ! collect($items)->contains(fn ($item) => str_contains((string) $item['id'], 'rsp_preview')))
                ->where('questionnaires', fn ($items) => ! collect($items)->contains('id', 'tpl_other')));
    }
}
