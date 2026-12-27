<?php

namespace App\Http\Controllers;

use App\Models\Response as FormResponse;
use App\Support\Logic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MyResponsesController extends Controller
{
    public function index(Request $request): Response
    {
        $userId = $request->user()->id;

        $rows = FormResponse::query()
            ->with('template')
            ->where('user_id', $userId)
            ->where('is_preview', false)
            ->orderByDesc('submitted_at')
            ->orderByDesc('started_at')
            ->get();

        $responses = $rows->map(function (FormResponse $response) {
            $template = $response->template;
            $schema = $template?->liveSchema() ?? ['settings' => [], 'questions' => []];
            $answers = $response->answers_json ?? [];
            $items = [];
            $answered = 0;

            foreach (Logic::visibleQuestions($schema, $answers) as $question) {
                $id = (string) ($question['id'] ?? '');
                if ($id === '') {
                    continue;
                }
                $value = $answers[$id] ?? null;
                $formatted = $this->formatAnswer($question, $value);
                $isAnswered = $formatted !== '—';
                if ($isAnswered) {
                    $answered++;
                }
                $items[] = [
                    'id' => $id,
                    'label' => (string) ($question['label'] ?? $id),
                    'type' => (string) ($question['type'] ?? 'texte_court'),
                    'answer' => $formatted,
                    'answered' => $isAnswered,
                ];
            }

            $published = $template && $template->status === 'publie' && $template->slug;

            return [
                'id' => $response->id,
                'status' => $response->status,
                'startedAt' => optional($response->started_at)->toDateTimeString(),
                'submittedAt' => optional($response->submitted_at)->toDateTimeString(),
                'answered' => $answered,
                // Nombre de questions réellement visibles pour cette réponse
                // (les questions conditionnelles masquées ne sont pas comptées).
                'total' => count($items),
                'questionnaire' => [
                    'id' => $template?->id,
                    'title' => $template?->title ?? 'Questionnaire',
                    'slug' => $template?->slug,
                    'published' => (bool) $published,
                    'publicUrl' => $published ? route('runtime.show', $template->slug) : null,
                ],
                'resumeUrl' => $response->status === 'brouillon' && $published
                    ? route('runtime.show', $template->slug).'?token='.$response->token
                    : null,
                'items' => $items,
            ];
        })->values();

        return Inertia::render('Responses/Index', [
            'responses' => $responses,
        ]);
    }

    public function destroy(Request $request, string $response): RedirectResponse
    {
        $row = FormResponse::query()
            ->where('id', $response)
            ->where('user_id', $request->user()->id)
            ->where('is_preview', false)
            ->firstOrFail();

        $row->synthesis()?->delete();
        $row->delete();

        return back()->with('success', 'Réponse supprimée.');
    }

    /**
     * @param  array<string, mixed>  $question
     */
    private function formatAnswer(array $question, mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return '—';
        }

        $display = function (mixed $item) use ($question): string {
            $item = is_scalar($item) ? (string) $item : json_encode($item, JSON_UNESCAPED_UNICODE);
            $type = $question['type'] ?? '';
            if ($type === 'oui_non') {
                return match ($item) {
                    'oui' => 'Oui',
                    'non' => 'Non',
                    default => (string) $item,
                };
            }
            foreach ($question['options'] ?? [] as $option) {
                if (is_array($option) && (string) ($option['id'] ?? '') === $item) {
                    return (string) ($option['label'] ?? $item);
                }
            }

            return (string) $item;
        };

        if (is_array($value)) {
            $parts = array_map($display, array_values($value));

            return $parts === [] ? '—' : implode(', ', $parts);
        }

        return $display($value);
    }
}
