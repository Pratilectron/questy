<?php

namespace Tests\Feature;

use App\Models\Response;
use App\Models\Template;
use App\Models\User;
use App\Support\Slugs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class QuestionnaireFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_cannot_see_each_others_drafts_and_can_duplicate_a_seed(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $seed = $this->seedTemplate();

        $this->actingAs($owner)
            ->post(route('templates.duplicate', $seed))
            ->assertRedirect();

        $copy = Template::query()->where('owner_id', (string) $owner->id)->first();
        $this->assertNotNull($copy);
        $this->assertSame('brouillon', $copy->status);
        $this->assertNull($copy->slug);
        $this->assertNotSame($seed->schema_json['questions'][0]['id'], $copy->schema_json['questions'][0]['id']);

        $this->actingAs($other)
            ->get(route('templates.edit', $copy))
            ->assertNotFound();

        $this->actingAs($other)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('questionnaires', 0));
    }

    public function test_preview_does_not_write_and_unpublished_slug_is_closed(): void
    {
        $owner = User::factory()->create();
        $seed = $this->seedTemplate();

        $this->actingAs($owner)->post(route('templates.duplicate', $seed));
        $copy = Template::query()->where('owner_id', (string) $owner->id)->first();

        $this->actingAs($owner)
            ->get(route('templates.preview', $copy))
            ->assertOk();
        $this->assertDatabaseCount('responses', 0);

        $this->actingAs($owner)->post(route('templates.publish', $copy));
        $copy->refresh();
        $this->assertSame('publie', $copy->status);
        $this->assertNotNull($copy->slug);

        $this->get('/q/'.$copy->slug)->assertOk();

        $copy->schema_json = array_merge($copy->schema_json, [
            'questions' => array_merge($copy->schema_json['questions'], [[
                'id' => 'q_later',
                'type' => 'texte_court',
                'label' => 'Question invisible',
                'required' => false,
            ]]),
        ]);
        $copy->save();

        $this->get('/q/'.$copy->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Runtime/Show')
                ->where('template.schema.questions', fn ($questions) => collect($questions)->every(
                    fn ($question) => ($question['label'] ?? '') !== 'Question invisible'
                )));

        $this->actingAs($owner)->post(route('templates.unpublish', $copy));
        $this->get('/q/'.$copy->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Runtime/Closed'));
    }

    public function test_respondent_can_submit_and_owner_sees_synthesis_and_csv(): void
    {
        Http::fake();
        $owner = User::factory()->create();
        $seed = $this->seedTemplate();
        $this->actingAs($owner)->post(route('templates.duplicate', $seed));
        $copy = Template::query()->where('owner_id', (string) $owner->id)->first();
        $this->actingAs($owner)->post(route('templates.publish', $copy));
        $copy->refresh();

        $this->postJson('/q/'.$copy->slug.'/start')->assertOk();
        $token = Response::query()->first()->token;
        $questions = $copy->published_schema_json['questions'];
        $answers = [
            $questions[0]['id'] => 4,
            $questions[1]['id'] => 'non',
            $questions[2]['id'] => 'Le délai était trop long pour recommander ce service.',
        ];

        $this->postJson('/q/'.$copy->slug.'/submit', [
            'token' => $token,
            'answers' => $answers,
            'consent' => true,
        ])->assertOk();

        $response = Response::query()->first();
        $this->assertSame('soumise', $response->status);

        $this->actingAs($owner)
            ->get(route('inbox.show', [$copy, $response]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Inbox/Show')
                ->where('synthesis.verbatim.0.text', 'Le délai était trop long pour recommander ce service.')
                ->has('synthesis.themeScores.satisfaction'));

        $this->actingAs($owner)
            ->get(route('inbox.csv', $copy))
            ->assertOk();
    }

    public function test_publishing_duplicate_titles_generates_unique_suffixed_slug(): void
    {
        $owner = User::factory()->create();
        $seed = $this->seedTemplate();

        $this->actingAs($owner)->post(route('templates.duplicate', $seed));
        $this->actingAs($owner)->post(route('templates.duplicate', $seed));
        $copies = Template::query()->where('owner_id', (string) $owner->id)->get();
        $this->assertCount(2, $copies);

        [$first, $second] = $copies;

        $this->actingAs($owner)->post(route('templates.publish', $first));
        $first->refresh();
        $this->assertSame('copie-de-sondage-de-satisfaction', $first->slug);

        $this->actingAs($owner)->post(route('templates.publish', $second));
        $second->refresh();
        $this->assertMatchesRegularExpression('/^copie-de-sondage-de-satisfaction-[0-9a-f]{6}$/', $second->slug);
        $this->assertNotSame($first->slug, $second->slug);

        // Republier ne change jamais le slug déjà publié.
        $this->actingAs($owner)->post(route('templates.publish', $first));
        $this->assertSame('copie-de-sondage-de-satisfaction', $first->refresh()->slug);
    }

    public function test_slug_generation_truncates_long_titles_and_falls_back_when_empty(): void
    {
        $long = new Template([
            'id' => 'tpl_long',
            'slug' => null,
            'title' => 'Enquête de satisfaction détaillée sur l’accueil téléphonique et la qualité du service rendu aux usagers',
        ]);
        $slug = Slugs::forTemplate($long);
        $this->assertLessThanOrEqual(40, \strlen($slug));
        $this->assertStringStartsWith('enquete-de-satisfaction', $slug);
        $this->assertStringEndsNotWith('-', $slug);

        $symbolOnly = new Template(['id' => 'tpl_symbol', 'slug' => null, 'title' => '🎉🎉']);
        $this->assertSame('questionnaire', Slugs::forTemplate($symbolOnly));
    }

    private function seedTemplate(): Template
    {
        return Template::query()->create([
            'id' => 'tpl_satisfaction',
            'slug' => 'sondage-satisfaction',
            'title' => 'Sondage de satisfaction',
            'description' => 'Mesurer la satisfaction.',
            'category' => 'satisfaction',
            'status' => 'publie',
            'version' => 1,
            'owner_id' => 'system',
            'schema_json' => [
                'settings' => [
                    'welcomeTitle' => 'Votre avis compte',
                    'welcomeText' => 'Deux minutes.',
                    'closingText' => 'Merci.',
                    'consentText' => 'J’accepte.',
                    'accent' => '#00e5ff',
                ],
                'questions' => [
                    [
                        'id' => 'q_sat_globale',
                        'type' => 'echelle',
                        'label' => 'Dans l’ensemble, quel est votre niveau de satisfaction ?',
                        'required' => true,
                        'theme' => 'satisfaction',
                        'scale' => ['min' => 1, 'max' => 5],
                    ],
                    [
                        'id' => 'q_sat_recommande',
                        'type' => 'oui_non',
                        'label' => 'Recommanderiez-vous ce service à un proche ?',
                        'required' => true,
                        'theme' => 'satisfaction',
                    ],
                    [
                        'id' => 'q_sat_pourquoi_non',
                        'type' => 'texte_long',
                        'label' => 'Qu’est-ce qui vous empêcherait de le recommander ?',
                        'required' => true,
                        'logic' => [
                            'action' => 'show',
                            'whenQuestionId' => 'q_sat_recommande',
                            'whenEquals' => 'non',
                        ],
                    ],
                ],
            ],
            'retention_months' => 12,
        ]);
    }
}
