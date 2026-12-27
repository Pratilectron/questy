<?php

namespace Tests\Feature;

use App\Models\Template;
use App\Models\User;
use App\Support\Ids;
use App\Support\QuestionnaireDesign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class QuestionnaireDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_design_helpers_normalize_theme_and_options(): void
    {
        $defaults = QuestionnaireDesign::resolveSettings([]);
        $this->assertSame('ardoise', $defaults['theme']);
        $this->assertSame(QuestionnaireDesign::defaultDesign(), $defaults['design']);

        $resolved = QuestionnaireDesign::resolveSettings([
            'theme' => 'papier',
            'design' => [
                'accent' => 'F0A',
                'fontDisplay' => 'fraunces',
                'fontSans' => 'police-inconnue',
                'radius' => 'pill',
                'width' => 'xxl',
            ],
        ]);
        $this->assertSame('papier', $resolved['theme']);
        $this->assertSame('#ff00aa', $resolved['design']['accent']);
        $this->assertSame('fraunces', $resolved['design']['fontDisplay']);
        $this->assertSame('theme', $resolved['design']['fontSans']);
        $this->assertSame('pill', $resolved['design']['radius']);
        $this->assertSame('standard', $resolved['design']['width']);

        $this->assertSame('#c46a4a', QuestionnaireDesign::normalizeAccent('#C46A4A'));
        $this->assertSame('#aabbcc', QuestionnaireDesign::normalizeAccent('abc'));
        $this->assertNull(QuestionnaireDesign::normalizeAccent('#zzz'));
        $this->assertNull(QuestionnaireDesign::normalizeAccent(null));

        $this->assertSame('ardoise', QuestionnaireDesign::resolveSettings(['theme' => 'inconnu'])['theme']);

        $schema = QuestionnaireDesign::normalizeSchema([
            'settings' => ['welcomeTitle' => 'Bonjour', 'accent' => '#00e5ff', 'theme' => 'mirage', 'displayMode' => 'grid'],
            'questions' => [],
        ]);
        $this->assertSame('mirage', $schema['settings']['theme']);
        $this->assertSame(QuestionnaireDesign::defaultDesign(), $schema['settings']['design']);
        // L'ancien accent de modèle reste intact pour la rétrocompatibilité.
        $this->assertSame('#00e5ff', $schema['settings']['accent']);
        $this->assertSame('Bonjour', $schema['settings']['welcomeTitle']);
        $this->assertSame('grid', $schema['settings']['displayMode']);
    }

    public function test_update_persists_design_and_falls_back_on_invalid_values(): void
    {
        $owner = User::factory()->create();
        $template = $this->makeTemplate($owner);

        $this->actingAs($owner)
            ->put(route('templates.update', $template), $this->payload($template, [
                'theme' => 'mimosa',
                'design' => [
                    'accent' => 'pas-une-couleur',
                    'fontDisplay' => 'comic-sans',
                    'fontSans' => 'inconnue',
                    'radius' => 'bulle',
                    'width' => 'géante',
                ],
            ]))
            ->assertRedirect();

        $saved = $template->fresh()->schema_json;
        $this->assertSame('ardoise', $saved['settings']['theme']);
        $this->assertSame(QuestionnaireDesign::defaultDesign(), $saved['settings']['design']);
        $this->assertSame('#00e5ff', $saved['settings']['accent']);

        $this->actingAs($owner)
            ->put(route('templates.update', $template), $this->payload($template, [
                'theme' => 'papier',
                'design' => [
                    'accent' => '#0F9',
                    'fontDisplay' => 'fraunces',
                    'fontSans' => 'space-grotesk',
                    'radius' => 'pill',
                    'width' => 'wide',
                ],
            ]))
            ->assertRedirect();

        $saved = $template->fresh()->schema_json;
        $this->assertSame('papier', $saved['settings']['theme']);
        $this->assertSame([
            'accent' => '#00ff99',
            'fontDisplay' => 'fraunces',
            'fontSans' => 'space-grotesk',
            'radius' => 'pill',
            'width' => 'wide',
        ], $saved['settings']['design']);
    }

    public function test_runtime_and_preview_expose_questionnaire_design_and_published_theme_wins(): void
    {
        $owner = User::factory()->create();
        $template = $this->makeTemplate($owner);

        $this->actingAs($owner)
            ->put(route('templates.update', $template), $this->payload($template, [
                'theme' => 'papier',
                'design' => [
                    'accent' => '#123456',
                    'fontDisplay' => 'nunito',
                    'fontSans' => 'tahoma',
                    'radius' => 'round',
                    'width' => 'compact',
                ],
            ]))
            ->assertRedirect();

        $this->actingAs($owner)->post(route('templates.publish', $template))->assertRedirect();
        $template->refresh();
        $this->assertNotNull($template->slug);

        $this->get('/q/'.$template->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Runtime/Show')
                ->where('template.schema.settings.theme', 'papier')
                ->where('template.schema.settings.design.accent', '#123456')
                ->where('template.schema.settings.design.fontDisplay', 'nunito')
                ->where('template.schema.settings.design.fontSans', 'tahoma')
                ->where('template.schema.settings.design.radius', 'round')
                ->where('template.schema.settings.design.width', 'compact'));

        // Le brouillon modifié sans republication n'affecte pas la page publique.
        $draft = $template->fresh()->schema_json;
        $draft['settings']['theme'] = 'cassette';
        $draft['settings']['design']['accent'] = '#abcdef';
        $template->schema_json = $draft;
        $template->save();

        $this->get('/q/'.$template->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Runtime/Show')
                ->where('template.schema.settings.theme', 'papier')
                ->where('template.schema.settings.design.accent', '#123456'));

        // L'aperçu du propriétaire montre le schéma de travail.
        $this->actingAs($owner)
            ->get(route('templates.preview', $template))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Runtime/Show')
                ->where('template.schema.settings.theme', 'cassette')
                ->where('template.schema.settings.design.accent', '#abcdef'));

        // Un questionnaire publié sans design stocké expose le design par défaut normalisé.
        $legacy = $this->makeTemplate($owner, published: true, settings: ['welcomeTitle' => 'Ancien']);
        $this->get('/q/'.$legacy->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Runtime/Show')
                ->where('template.schema.settings.theme', 'ardoise')
                ->where('template.schema.settings.design', QuestionnaireDesign::defaultDesign()));
    }

    public function test_import_export_duplicate_and_edit_preserve_design(): void
    {
        $owner = User::factory()->create();
        $template = $this->makeTemplate($owner);

        $this->actingAs($owner)
            ->get(route('templates.edit', $template))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Builder/Edit')
                ->where('template.schema.settings.theme', 'ardoise')
                ->where('template.schema.settings.design.width', 'standard')
                ->where('template.schema.settings.design.accent', null));

        $this->actingAs($owner)
            ->post(route('templates.import', $template), [
                'schema' => [
                    'settings' => [
                        'welcomeTitle' => 'Importé',
                        'theme' => 'brume',
                        'design' => [
                            'accent' => '#ABC',
                            'fontDisplay' => 'tahoma',
                            'fontSans' => 'police-inconnue',
                            'radius' => 'sharp',
                            'width' => 'wide',
                        ],
                    ],
                    'questions' => [[
                        'id' => 'q_import_1',
                        'type' => 'texte_court',
                        'label' => 'Question importée',
                        'required' => false,
                    ]],
                ],
            ])
            ->assertRedirect();

        $saved = $template->fresh()->schema_json;
        $this->assertSame('brume', $saved['settings']['theme']);
        $this->assertSame([
            'accent' => '#aabbcc',
            'fontDisplay' => 'tahoma',
            'fontSans' => 'theme',
            'radius' => 'sharp',
            'width' => 'wide',
        ], $saved['settings']['design']);

        $export = $this->actingAs($owner)->get(route('templates.export', $template))->assertOk();
        $exported = json_decode($export->getContent(), true);
        $this->assertSame('brume', $exported['schema']['settings']['theme']);
        $this->assertSame('#aabbcc', $exported['schema']['settings']['design']['accent']);

        $this->actingAs($owner)->post(route('templates.duplicate', $template))->assertRedirect();
        $copy = Template::query()->where('owner_id', (string) $owner->id)->where('id', '!=', $template->id)->first();
        $this->assertNotNull($copy);
        $this->assertSame('brume', $copy->schema_json['settings']['theme']);
        $this->assertSame('#aabbcc', $copy->schema_json['settings']['design']['accent']);
        $this->assertSame('wide', $copy->schema_json['settings']['design']['width']);

        $this->actingAs($owner)
            ->get(route('templates.edit', $template))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Builder/Edit')
                ->where('template.schema.settings.theme', 'brume')
                ->where('template.schema.settings.design.accent', '#aabbcc')
                ->where('template.schema.settings.design.radius', 'sharp'));
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function makeTemplate(User $owner, bool $published = false, array $settings = []): Template
    {
        $schema = [
            'settings' => array_merge([
                'welcomeTitle' => 'Bienvenue',
                'welcomeText' => 'Répondez en deux minutes.',
                'closingText' => 'Merci.',
                'consentText' => 'J’accepte.',
                'accent' => '#00e5ff',
                'displayMode' => 'single',
            ], $settings),
            'questions' => [[
                'id' => 'q_design_1',
                'type' => 'texte_court',
                'label' => 'Votre prénom',
                'required' => false,
            ]],
        ];

        return Template::query()->create([
            'id' => Ids::make('tpl'),
            'slug' => $published ? 'design-'.Str::lower(Str::random(10)) : null,
            'title' => 'Questionnaire design',
            'description' => 'Test du design par questionnaire.',
            'category' => 'sondage',
            'status' => $published ? 'publie' : 'brouillon',
            'version' => 1,
            'owner_id' => (string) $owner->id,
            'schema_json' => $schema,
            'published_schema_json' => $published ? $schema : null,
            'published_at' => $published ? now() : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $design
     * @return array<string, mixed>
     */
    private function payload(Template $template, array $design): array
    {
        $schema = $template->fresh()->schema_json;
        $schema['settings']['theme'] = $design['theme'] ?? 'ardoise';
        $schema['settings']['design'] = $design['design'] ?? QuestionnaireDesign::defaultDesign();

        return [
            'title' => $template->title,
            'description' => $template->description,
            'category' => $template->category,
            'retentionMonths' => 12,
            'schema' => $schema,
        ];
    }
}
