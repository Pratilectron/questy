<?php

namespace Tests\Feature;

use App\Models\Response as FormResponse;
use App\Models\Template;
use App\Models\User;
use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use App\Support\Ids;
use App\Support\Themes;
use App\Support\Webhooks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RespondentAccountsAndThemesTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_mode_uses_live_visibility_and_reports_missing_answers(): void
    {
        $template = $this->publishedTemplate('page');

        $this->get('/q/'.$template->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Runtime/Show')
                ->where('template.schema.settings.displayMode', 'page'));

        $start = $this->postJson('/q/'.$template->slug.'/start')->assertOk();
        $token = $start->json('token');

        // La question conditionnelle (q_sat_pourquoi_non) est masquée quand on répond « oui » :
        // elle ne doit pas bloquer la soumission même si elle est obligatoire.
        $this->postJson('/q/'.$template->slug.'/submit', [
            'token' => $token,
            'answers' => [
                'q_sat_globale' => 5,
                'q_sat_recommande' => 'oui',
            ],
            'consent' => true,
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertSame('soumise', FormResponse::query()->first()->status);

        // Sans réponse aux questions visibles, on reçoit les erreurs par question.
        $second = $this->postJson('/q/'.$template->slug.'/start')->assertOk();
        $response = $this->postJson('/q/'.$template->slug.'/submit', [
            'token' => $second->json('token'),
            'answers' => ['q_sat_globale' => ''],
            'consent' => true,
        ]);
        $response->assertStatus(422);
        $errors = $response->json('errors');
        $this->assertArrayHasKey('q_sat_globale', $errors);
        $this->assertArrayHasKey('q_sat_recommande', $errors);
        $this->assertArrayNotHasKey('q_sat_pourquoi_non', $errors);
    }

    public function test_grid_mode_is_exposed_and_accepts_submission(): void
    {
        $template = $this->publishedTemplate('grid');

        $this->get('/q/'.$template->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Runtime/Show')
                ->where('template.schema.settings.displayMode', 'grid'));

        $start = $this->postJson('/q/'.$template->slug.'/start')->assertOk();
        $token = $start->json('token');

        $this->postJson('/q/'.$template->slug.'/submit', [
            'token' => $token,
            'answers' => [
                'q_sat_globale' => 4,
                'q_sat_recommande' => 'oui',
            ],
            'consent' => true,
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertSame('soumise', FormResponse::query()->first()->status);
    }

    public function test_registering_from_questionnaire_claims_draft_and_links_submitted_response(): void
    {
        Http::fake();
        $template = $this->publishedTemplate('single');

        $start = $this->postJson('/q/'.$template->slug.'/start')->assertOk();
        $token = $start->json('token');

        $this->postJson('/q/'.$template->slug.'/account/register', [
            'name' => 'Camille Répondante',
            'email' => 'Camille@Example.test',
            'password' => 'password12',
            'password_confirmation' => 'password12',
            'token' => $token,
        ])->assertOk()->assertJson(['ok' => true]);

        $user = User::query()->where('email', 'camille@example.test')->first();
        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);

        $draft = FormResponse::query()->where('token', $token)->first();
        $this->assertSame((int) $user->id, (int) $draft->user_id);

        $this->postJson('/q/'.$template->slug.'/submit', [
            'token' => $token,
            'answers' => [
                'q_sat_globale' => 4,
                'q_sat_recommande' => 'non',
                'q_sat_pourquoi_non' => 'Trop lent.',
            ],
            'consent' => true,
        ])->assertOk();

        $draft->refresh();
        $this->assertSame('soumise', $draft->status);
        $this->assertSame((int) $user->id, (int) $draft->user_id);

        // Un autre compte ne peut pas revendiquer une réponse déjà rattachée.
        $this->postJson('/q/'.$template->slug.'/account/logout')->assertOk();
        $other = User::factory()->create(['password' => Hash::make('password12')]);

        $this->postJson('/q/'.$template->slug.'/account/login', [
            'email' => $other->email,
            'password' => 'password12',
            'token' => $token,
        ])->assertOk();

        $this->assertSame((int) $user->id, (int) $draft->fresh()->user_id);
        $this->assertAuthenticatedAs($other);
    }

    public function test_live_draft_started_anonymously_is_claimed_when_user_logs_in(): void
    {
        $template = $this->publishedTemplate('single');
        $user = User::factory()->create(['password' => Hash::make('password12')]);

        $start = $this->postJson('/q/'.$template->slug.'/start')->assertOk();
        $token = $start->json('token');
        $this->assertNull(FormResponse::query()->where('token', $token)->first()->user_id);

        $this->postJson('/q/'.$template->slug.'/account/login', [
            'email' => $user->email,
            'password' => 'password12',
            'token' => $token,
        ])->assertOk();

        $this->assertSame((int) $user->id, (int) FormResponse::query()->where('token', $token)->first()->user_id);

        // Mauvais mot de passe : erreur de champ, pas de session ouverte.
        $this->postJson('/q/'.$template->slug.'/account/logout')->assertOk();
        $this->postJson('/q/'.$template->slug.'/account/login', [
            'email' => $user->email,
            'password' => 'mauvais-mot-de-passe',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_respondent_resumes_own_draft_and_cannot_open_another_users_draft(): void
    {
        $template = $this->publishedTemplate('single');
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $start = $this->actingAs($owner)->postJson('/q/'.$template->slug.'/start')->assertOk();
        $ownerToken = $start->json('token');
        $this->assertSame((int) $owner->id, (int) FormResponse::query()->where('token', $ownerToken)->first()->user_id);

        $this->actingAs($owner)
            ->get('/q/'.$template->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Runtime/Show')
                ->where('response.token', $ownerToken)
                ->where('account.authenticated', true));

        $this->actingAs($stranger)
            ->get('/q/'.$template->slug.'?token='.$ownerToken)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Runtime/Show')
                ->where('response', null));

        // Un brouillon anonyme est automatiquement rattaché au compte connecté qui le reprend.
        $this->postJson('/q/'.$template->slug.'/account/logout');
        $guest = $this->postJson('/q/'.$template->slug.'/start')->assertOk();
        $guestToken = $guest->json('token');
        $this->assertNull(FormResponse::query()->where('token', $guestToken)->first()->user_id);

        $this->actingAs($stranger)->get('/q/'.$template->slug.'?token='.$guestToken)->assertOk();
        $this->assertSame((int) $stranger->id, (int) FormResponse::query()->where('token', $guestToken)->first()->user_id);
    }

    public function test_my_responses_lists_only_own_responses_and_deletes_them(): void
    {
        $template = $this->publishedTemplate('single');
        $me = User::factory()->create();
        $other = User::factory()->create();

        $mine = $this->makeResponse($template, ['user_id' => $me->id, 'status' => 'soumise', 'submitted_at' => now()]);
        $myDraft = $this->makeResponse($template, ['user_id' => $me->id, 'status' => 'brouillon']);
        $theirs = $this->makeResponse($template, ['user_id' => $other->id, 'status' => 'soumise', 'submitted_at' => now()]);

        $this->actingAs($me)
            ->get(route('my-responses.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Responses/Index')
                ->has('responses', 2)
                ->where('responses.0.id', $mine->id)
                ->where('responses.0.status', 'soumise')
                ->where('responses.0.questionnaire.title', 'Sondage page')
                ->where('responses.1.resumeUrl', fn ($url) => is_string($url) && str_contains($url, $myDraft->token)));

        $this->actingAs($me)
            ->delete(route('my-responses.destroy', $theirs->id))
            ->assertNotFound();
        $this->assertDatabaseHas('responses', ['id' => $theirs->id]);

        $this->actingAs($me)
            ->delete(route('my-responses.destroy', $mine->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('responses', ['id' => $mine->id]);
        $this->assertDatabaseHas('responses', ['id' => $myDraft->id]);

        $this->get(route('my-responses.index'))->assertOk();
        auth()->logout();
        $this->get(route('my-responses.index'))->assertRedirect(route('login'));
    }

    public function test_appearance_update_saves_valid_theme_and_rejects_unknown_one(): void
    {
        $user = User::factory()->create();
        $this->assertSame(Themes::DEFAULT, Themes::normalize(null));
        $this->assertCount(7, Themes::ids());

        $this->actingAs($user)
            ->patchJson(route('appearance.update'), ['theme' => 'cassette'])
            ->assertOk()
            ->assertJson(['ok' => true, 'theme' => 'cassette']);
        $this->assertSame('cassette', $user->fresh()->theme);

        $this->actingAs($user)
            ->patchJson(route('appearance.update'), ['theme' => 'neon-inconnu'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('theme');
        $this->assertSame('cassette', $user->fresh()->theme);

        // La page partage le thème du compte et la liste complète des thèmes.
        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Profile/Edit')
                ->where('theme', 'cassette')
                ->has('themes', 7));
    }

    public function test_webhook_delivery_uses_bundled_ca_bundle_and_marks_event_delivered(): void
    {
        Http::fake([
            'https://discord.com/api/webhooks/*' => Http::response('', 204),
        ]);

        $template = $this->publishedTemplate('single');
        $response = $this->makeResponse($template, ['status' => 'soumise', 'submitted_at' => now()]);

        $endpoint = WebhookEndpoint::query()->create([
            'id' => Ids::make('whe'),
            'template_id' => $template->id,
            'url' => 'https://discord.com/api/webhooks/123456789/secret-token',
            'secret' => 'whsec_test',
            'enabled' => true,
        ]);

        Webhooks::enqueue($template->id, $response->id, 'response.submitted', ['responseId' => $response->id]);

        $event = WebhookEvent::query()->first();
        $this->assertNotNull($event);
        $this->assertNotNull($event->delivered_at);
        $this->assertSame(1, (int) $event->attempts);
        $this->assertSame(204, (int) $event->last_status);
        $this->assertSame($endpoint->id, $event->endpoint_id);

        // Discord refuse un corps sans « content » : on vérifie que le message
        // envoyé est bien au format Discord et signé.
        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://discord.com/api/webhooks/123456789/secret-token'
                && $request->hasHeader('X-Templanta-Signature')
                && $request->hasHeader('X-Templanta-Event')
                && is_string($data['content'] ?? null)
                && str_contains($data['content'], 'Nouvelle réponse')
                && ! array_key_exists('data', $data)
                && ! array_key_exists('id', $data);
        });

        $bundle = Webhooks::caBundle();
        $this->assertNotNull($bundle);
        $this->assertFileExists($bundle);
        $this->assertStringContainsString('BEGIN CERTIFICATE', (string) file_get_contents($bundle));
        $this->assertGreaterThan(100000, filesize($bundle));
    }

    public function test_discord_detection_and_generic_payload_for_other_endpoints(): void
    {
        $this->assertTrue(Webhooks::isDiscordWebhook('https://discord.com/api/webhooks/123/abc'));
        $this->assertTrue(Webhooks::isDiscordWebhook('https://ptb.discord.com/api/v10/webhooks/123/abc'));
        $this->assertFalse(Webhooks::isDiscordWebhook('https://example.test/api/webhooks/123/abc'));
        $this->assertFalse(Webhooks::isDiscordWebhook('https://discord.com/other/path'));

        Http::fake([
            'https://exemple.test/hook' => Http::response('ok', 200),
        ]);

        $template = $this->publishedTemplate('page');
        $response = $this->makeResponse($template, ['status' => 'soumise', 'submitted_at' => now()]);

        WebhookEndpoint::query()->create([
            'id' => Ids::make('whe'),
            'template_id' => $template->id,
            'url' => 'https://exemple.test/hook',
            'secret' => 'whsec_test',
            'enabled' => true,
        ]);

        Webhooks::enqueue($template->id, $response->id, 'response.submitted', [
            'responseId' => $response->id,
            'slug' => $template->slug,
            'answers' => [
                ['id' => 'q_sat_globale', 'label' => 'Satisfaction globale', 'answer' => '4'],
            ],
        ]);

        $event = WebhookEvent::query()->first();
        $this->assertNotNull($event?->delivered_at);
        $this->assertSame(200, (int) $event->last_status);

        Http::assertSent(function ($request) use ($response) {
            $data = $request->data();
            $body = $request->body();
            $signature = 'sha256='.hash_hmac('sha256', $body, 'whsec_test');

            return $request->url() === 'https://exemple.test/hook'
                && $data['event'] === 'response.submitted'
                && $request->header('X-Templanta-Event')[0] === 'response.submitted'
                && ($data['data']['responseId'] ?? null) === $response->id
                && ! array_key_exists('content', $data)
                && $request->header('X-Templanta-Signature')[0] === $signature;
        });
    }

    private function publishedTemplate(string $displayMode): Template
    {
        $schema = [
            'settings' => [
                'welcomeTitle' => 'Votre avis compte',
                'welcomeText' => 'Deux minutes.',
                'closingText' => 'Merci.',
                'consentText' => 'J’accepte.',
                'accent' => '#c46a4a',
                'displayMode' => $displayMode,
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
        ];

        return Template::query()->create([
            'id' => Ids::make('tpl'),
            'slug' => 'sondage-page-'.strtolower(Ids::token()),
            'title' => 'Sondage page',
            'description' => 'Mesurer la satisfaction.',
            'category' => 'satisfaction',
            'status' => 'publie',
            'version' => 1,
            'owner_id' => 'system',
            'schema_json' => $schema,
            'published_schema_json' => $schema,
            'published_at' => now(),
            'retention_months' => 12,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeResponse(Template $template, array $overrides = []): FormResponse
    {
        return FormResponse::query()->create(array_merge([
            'id' => Ids::make('rsp'),
            'template_id' => $template->id,
            'template_version' => $template->version,
            'token' => Ids::token(),
            'status' => 'brouillon',
            'answers_json' => [],
            'started_at' => now(),
            'locale' => 'fr',
            'is_preview' => false,
        ], $overrides));
    }
}
