<?php

namespace App\Http\Controllers;

use App\Models\Response as FormResponse;
use App\Models\Template;
use App\Support\Synthesis;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InboxController extends Controller
{
    public function index(Request $request, Template $template): Response
    {
        $this->owner($request, $template);
        $status = $request->query('status');
        $from = $request->query('from');
        $to = $request->query('to');

        $query = FormResponse::query()
            ->where('template_id', $template->id)
            ->where('is_preview', false)
            ->orderByDesc('started_at');
        if (in_array($status, ['brouillon', 'soumise'], true)) {
            $query->where('status', $status);
        }
        if (is_string($from) && $from !== '') {
            $query->whereDate('started_at', '>=', $from);
        }
        if (is_string($to) && $to !== '') {
            $query->whereDate('started_at', '<=', $to);
        }

        return Inertia::render('Inbox/Index', [
            'template' => ['id' => $template->id, 'title' => $template->title],
            'inProgress' => FormResponse::query()->where('template_id', $template->id)->where('status', 'brouillon')->where('is_preview', false)->count(),
            'responses' => $query->get()->map(fn (FormResponse $row) => [
                'id' => $row->id,
                'status' => $row->status,
                'startedAt' => optional($row->started_at)->toDateTimeString(),
                'submittedAt' => optional($row->submitted_at)->toDateTimeString(),
            ]),
            'filter' => $status,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function show(Request $request, Template $template, FormResponse $response): Response
    {
        $this->owner($request, $template);
        abort_unless($response->template_id === $template->id, 404);

        $schema = $template->liveSchema();
        $synthesis = $response->synthesis?->payload_json
            ?? Synthesis::build($schema, $response->answers_json ?? []);

        return Inertia::render('Inbox/Show', [
            'template' => ['id' => $template->id, 'title' => $template->title, 'schema' => $schema],
            'response' => [
                'id' => $response->id,
                'status' => $response->status,
                'answers' => $response->answers_json ?? [],
                'submittedAt' => optional($response->submitted_at)->toDateTimeString(),
            ],
            'synthesis' => $synthesis,
        ]);
    }

    public function destroy(Request $request, Template $template, FormResponse $response)
    {
        $this->owner($request, $template);
        abort_unless($response->template_id === $template->id, 404);
        $response->synthesis()?->delete();
        $response->delete();

        return redirect()->route('inbox.index', $template)->with('success', 'Réponse supprimée.');
    }

    public function csv(Request $request, Template $template): StreamedResponse
    {
        $this->owner($request, $template);
        $partial = $request->boolean('partial');
        $schema = $template->liveSchema();
        $questions = $schema['questions'] ?? [];
        $rows = FormResponse::query()
            ->where('template_id', $template->id)
            ->where('is_preview', false)
            ->where('status', $partial ? 'brouillon' : 'soumise')
            ->orderBy('started_at')
            ->get();

        $filename = $partial ? 'reponses-incompletes.csv' : 'reponses.csv';

        return response()->streamDownload(function () use ($rows, $questions, $partial) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $header = ['id', 'statut', 'debut', 'soumission'];
            foreach ($questions as $question) {
                $header[] = $question['label'] ?? $question['id'];
            }
            fputcsv($out, $header, ';');
            foreach ($rows as $row) {
                $line = [
                    $row->id,
                    $partial ? 'incomplet' : $row->status,
                    optional($row->started_at)->toDateTimeString(),
                    optional($row->submitted_at)->toDateTimeString(),
                ];
                foreach ($questions as $question) {
                    $value = $row->answers_json[$question['id']] ?? '';
                    $line[] = is_array($value) ? implode('|', $value) : (string) $value;
                }
                fputcsv($out, $line, ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function json(Request $request, Template $template)
    {
        $this->owner($request, $template);
        $responses = FormResponse::query()
            ->where('template_id', $template->id)
            ->where('status', 'soumise')
            ->where('is_preview', false)
            ->get();

        return response()->json([
            'schema' => $template->liveSchema(),
            'responses' => $responses,
        ], 200, [
            'Content-Disposition' => 'attachment; filename="reponses.json"',
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    private function owner(Request $request, Template $template): void
    {
        abort_unless($template->isOwnedBy($request->user()->id), 404);
    }
}
