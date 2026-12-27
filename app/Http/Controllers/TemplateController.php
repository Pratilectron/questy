<?php

namespace App\Http\Controllers;

use App\Models\ShareToken;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Support\Duplicator;
use App\Support\Ids;
use App\Support\Logic;
use App\Support\QuestionnaireDesign;
use App\Support\Slugs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TemplateController extends Controller
{
    public function duplicate(Request $request, Template $template): RedirectResponse
    {
        abort_unless($template->isSystem() || $template->isOwnedBy($request->user()->id), 404);

        $copy = Template::query()->create([
            'id' => Ids::make('tpl'),
            'slug' => null,
            'title' => 'Copie de '.$template->title,
            'description' => $template->description,
            'category' => $template->category,
            'status' => 'brouillon',
            'version' => 1,
            'owner_id' => (string) $request->user()->id,
            'schema_json' => Duplicator::cloneSchema($template->schema_json ?? ['settings' => [], 'questions' => []]),
            'retention_months' => $template->retention_months ?? 12,
        ]);

        return redirect()->route('templates.edit', $copy);
    }

    public function edit(Request $request, Template $template): Response
    {
        $this->authorizeOwner($request, $template);

        return Inertia::render('Builder/Edit', [
            'template' => [
                'id' => $template->id,
                'title' => $template->title,
                'description' => $template->description,
                'category' => $template->category,
                'status' => $template->status,
                'slug' => $template->slug,
                'version' => $template->version,
                'retentionMonths' => $template->retention_months,
                'schema' => QuestionnaireDesign::normalizeSchema($template->schema_json ?? ['settings' => [], 'questions' => []]),
            ],
        ]);
    }

    public function update(Request $request, Template $template): RedirectResponse
    {
        $this->authorizeOwner($request, $template);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['required', 'string', 'max:40'],
            'retentionMonths' => ['required', 'integer', 'min:1', 'max:120'],
            'schema' => ['required', 'array'],
            'schema.settings' => ['required', 'array'],
            'schema.questions' => ['present', 'array'],
        ]);

        $template->fill([
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'category' => $data['category'],
            'retention_months' => $data['retentionMonths'],
            'schema_json' => QuestionnaireDesign::normalizeSchema($data['schema']),
        ])->save();

        return back()->with('success', 'Enregistré');
    }

    public function destroy(Request $request, Template $template): RedirectResponse
    {
        $this->authorizeOwner($request, $template);
        $template->responses()->delete();
        $template->delete();

        return redirect()->route('dashboard')->with('success', 'Questionnaire supprimé.');
    }

    public function export(Request $request, Template $template)
    {
        $this->authorizeOwner($request, $template);

        return response()->json([
            'title' => $template->title,
            'description' => $template->description,
            'category' => $template->category,
            'schema' => QuestionnaireDesign::normalizeSchema($template->schema_json ?? ['settings' => [], 'questions' => []]),
        ], 200, [
            'Content-Disposition' => 'attachment; filename="'.$template->id.'.json"',
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public function import(Request $request, Template $template): RedirectResponse
    {
        $this->authorizeOwner($request, $template);
        $data = $request->validate([
            'schema' => ['required', 'array'],
            'schema.questions' => ['required', 'array'],
            'schema.settings' => ['sometimes', 'array'],
        ]);
        // On reprend le schéma complet (settings inclus) : les règles de validation
        // ci-dessus ne garantissent que la présence des questions.
        $schema = $request->input('schema', $data['schema']);
        $template->schema_json = QuestionnaireDesign::normalizeSchema(is_array($schema) ? $schema : $data['schema']);
        $template->save();

        return back()->with('success', 'Schéma importé.');
    }

    public function publish(Request $request, Template $template): RedirectResponse
    {
        $this->authorizeOwner($request, $template);
        $errors = Logic::publishErrors($template->schema_json ?? [], $template->title);
        if ($errors !== []) {
            return back()->withErrors(['publish' => implode(' ', $errors)]);
        }

        $slug = Slugs::forTemplate($template);

        $version = $template->status === 'publie' ? $template->version + 1 : max(1, $template->version);
        $template->fill([
            'slug' => $slug,
            'status' => 'publie',
            'version' => $version,
            'published_schema_json' => $template->schema_json,
            'published_at' => now(),
        ])->save();

        TemplateVersion::query()->updateOrCreate(
            ['template_id' => $template->id, 'version' => $version],
            ['id' => Ids::make('ver'), 'schema_json' => $template->schema_json, 'created_at' => now()],
        );

        return back()->with('success', 'Questionnaire publié.');
    }

    public function unpublish(Request $request, Template $template): RedirectResponse
    {
        $this->authorizeOwner($request, $template);
        $template->status = 'brouillon';
        $template->save();

        return back()->with('success', 'Questionnaire dépublié.');
    }

    public function preview(Request $request, Template $template): Response
    {
        $this->authorizeOwner($request, $template);

        return Inertia::render('Runtime/Show', [
            'mode' => 'preview',
            'template' => $this->publicPayload($template, $template->schema_json),
            'response' => null,
        ]);
    }

    public function share(Request $request, Template $template): Response
    {
        $this->authorizeOwner($request, $template);

        $private = ShareToken::query()
            ->where('template_id', $template->id)
            ->whereNull('revoked_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'url' => $template->slug ? route('runtime.show', $template->slug).'?token='.$row->token : null,
                'expiresAt' => optional($row->expires_at)->toDateTimeString(),
            ]);

        return Inertia::render('Templates/Share', [
            'template' => [
                'id' => $template->id,
                'title' => $template->title,
                'status' => $template->status,
                'slug' => $template->slug,
                'publicUrl' => $template->slug ? route('runtime.show', $template->slug) : null,
                'embedUrl' => $template->slug ? route('runtime.embed', $template->slug) : null,
                'privateLinks' => $private,
            ],
        ]);
    }

    public function createShareToken(Request $request, Template $template): RedirectResponse
    {
        $this->authorizeOwner($request, $template);
        $data = $request->validate([
            'expiresAt' => ['nullable', 'date'],
        ]);
        $token = Ids::token();
        ShareToken::query()->create([
            'id' => Ids::make('shr'),
            'template_id' => $template->id,
            'token' => $token,
            'token_hash' => hash('sha256', $token),
            'expires_at' => $data['expiresAt'] ?? null,
            'created_at' => now(),
        ]);

        return back()->with('success', 'Lien privé créé.');
    }

    public function revokeShareToken(Request $request, Template $template, string $shareToken): RedirectResponse
    {
        $this->authorizeOwner($request, $template);
        $row = ShareToken::query()
            ->where('template_id', $template->id)
            ->where('id', $shareToken)
            ->firstOrFail();
        $row->revoked_at = now();
        $row->save();

        return back()->with('success', 'Lien privé révoqué.');
    }

    private function authorizeOwner(Request $request, Template $template): void
    {
        abort_unless($template->isOwnedBy($request->user()->id), 404);
    }

    /**
     * @param  array<string, mixed>|null  $schema
     * @return array<string, mixed>
     */
    private function publicPayload(Template $template, ?array $schema): array
    {
        return [
            'id' => $template->id,
            'title' => $template->title,
            'description' => $template->description,
            'slug' => $template->slug,
            'schema' => QuestionnaireDesign::normalizeSchema($schema ?? ['settings' => [], 'questions' => []]),
        ];
    }
}
