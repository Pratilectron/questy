<?php

namespace App\Http\Controllers;

use App\Models\FormSession;
use App\Models\Response as FormResponse;
use App\Models\Template;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const PARIS = 'Europe/Paris';

    public function __invoke(Request $request): Response
    {
        $ownerId = (string) $request->user()->id;

        $templates = Template::query()
            ->where('owner_id', $ownerId)
            ->orderByDesc('updated_at')
            ->get();

        $ids = $templates->pluck('id')->all();

        $submitted = $ids === [] ? collect() : FormResponse::query()
            ->whereIn('template_id', $ids)
            ->where('is_preview', false)
            ->where('status', 'soumise')
            ->get(['id', 'template_id', 'submitted_at', 'started_at', 'device_class']);

        $sessions = $ids === [] ? collect() : FormSession::query()
            ->whereIn('template_id', $ids)
            ->where('is_preview', false)
            ->get(['id', 'template_id', 'visitor_key', 'viewed_at', 'started_at']);

        $today = now(self::PARIS)->startOfDay();

        // Série quotidienne sur 30 jours : réponses soumises et vues.
        $daily = [];
        for ($i = 29; $i >= 0; $i--) {
            $key = $today->copy()->subDays($i)->toDateString();
            $daily[$key] = ['date' => $key, 'responses' => 0, 'views' => 0];
        }
        foreach ($submitted as $row) {
            if (! $row->submitted_at) {
                continue;
            }
            $key = Carbon::parse($row->submitted_at)->timezone(self::PARIS)->toDateString();
            if (isset($daily[$key])) {
                $daily[$key]['responses']++;
            }
        }
        foreach ($sessions as $session) {
            if (! $session->viewed_at) {
                continue;
            }
            $key = Carbon::parse($session->viewed_at)->timezone(self::PARIS)->toDateString();
            if (isset($daily[$key])) {
                $daily[$key]['views']++;
            }
        }

        $now = now();
        $since7 = $now->copy()->subDays(7);
        $since14 = $now->copy()->subDays(14);
        $since30 = $now->copy()->subDays(30);
        $since60 = $now->copy()->subDays(60);

        $submittedAt = fn ($row) => $row->submitted_at ? Carbon::parse($row->submitted_at) : null;

        $responsesLast7 = $submitted->filter(fn ($row) => ($at = $submittedAt($row)) && $at->greaterThanOrEqualTo($since7))->count();
        $responsesPrev7 = $submitted->filter(fn ($row) => ($at = $submittedAt($row)) && $at->greaterThanOrEqualTo($since14) && $at->lessThan($since7))->count();
        $responses30 = $submitted->filter(fn ($row) => ($at = $submittedAt($row)) && $at->greaterThanOrEqualTo($since30))->count();
        $responsesPrev30 = $submitted->filter(fn ($row) => ($at = $submittedAt($row)) && $at->greaterThanOrEqualTo($since60) && $at->lessThan($since30))->count();

        $views30 = $sessions->filter(fn ($s) => $s->viewed_at && Carbon::parse($s->viewed_at)->greaterThanOrEqualTo($since30))->count();
        $starts30 = $sessions->filter(fn ($s) => $s->started_at && Carbon::parse($s->started_at)->greaterThanOrEqualTo($since30))->count();
        $unique30 = $sessions
            ->filter(fn ($s) => $s->viewed_at && Carbon::parse($s->viewed_at)->greaterThanOrEqualTo($since30))
            ->pluck('visitor_key')
            ->filter()
            ->unique()
            ->count();
        if ($unique30 === 0) {
            $unique30 = $views30;
        }

        // Mini-tendance sur 14 jours pour chaque questionnaire.
        $sparkDays = [];
        for ($i = 13; $i >= 0; $i--) {
            $sparkDays[] = $today->copy()->subDays($i)->toDateString();
        }
        $sparkIndex = array_flip($sparkDays);
        $byTemplate = $submitted->groupBy('template_id');

        $questionnaires = $templates->map(function (Template $template) use ($byTemplate, $sparkDays, $sparkIndex) {
            $card = $this->card($template);
            $rows = $byTemplate->get($template->id, collect());
            $spark = array_fill(0, count($sparkDays), 0);
            $last = null;
            foreach ($rows as $row) {
                if (! $row->submitted_at) {
                    continue;
                }
                $at = Carbon::parse($row->submitted_at);
                if ($last === null || $at->greaterThan($last)) {
                    $last = $at;
                }
                $day = $at->copy()->timezone(self::PARIS)->toDateString();
                if (isset($sparkIndex[$day])) {
                    $spark[$sparkIndex[$day]]++;
                }
            }
            $card['responses'] = $rows->count();
            $card['lastResponseAt'] = $last?->toDateTimeString();
            $card['spark'] = $spark;

            return $card;
        });

        $models = Template::query()
            ->where('owner_id', 'system')
            ->orderBy('title')
            ->get()
            ->map(function (Template $template) {
                $card = $this->card($template);
                $card['questions'] = array_map(fn ($question) => [
                    'id' => $question['id'] ?? '',
                    'label' => $question['label'] ?? '',
                    'type' => $question['type'] ?? '',
                    'required' => (bool) ($question['required'] ?? false),
                ], $template->schema_json['questions'] ?? []);

                return $card;
            });

        return Inertia::render('Dashboard', [
            'questionnaires' => $questionnaires,
            'models' => $models,
            'daily' => array_values($daily),
            'summary' => [
                'total' => $templates->count(),
                'published' => $templates->where('status', 'publie')->count(),
                'drafts' => $templates->where('status', '!=', 'publie')->count(),
                'responses' => $submitted->count(),
                'responsesLast7' => $responsesLast7,
                'responsesPrev7' => $responsesPrev7,
                'responses30' => $responses30,
                'responsesPrev30' => $responsesPrev30,
                'views30' => $views30,
                'uniqueVisitors30' => $unique30,
                'starts30' => $starts30,
                'completionRate' => $starts30 > 0 ? round($responses30 / $starts30, 4) : null,
            ],
            'activity' => $this->activity($templates, $submitted),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function activity($templates, $submitted): array
    {
        $titles = $templates->pluck('title', 'id');
        $items = [];

        foreach ($submitted as $row) {
            if (! $row->submitted_at) {
                continue;
            }
            $items[] = [
                'id' => 'response_'.$row->id,
                'kind' => 'response',
                'title' => 'Nouvelle réponse',
                'meta' => 'Réf. '.strtoupper(substr($row->id, -6)).($row->device_class ? ' · '.$row->device_class : ''),
                'templateId' => $row->template_id,
                'templateTitle' => $titles[$row->template_id] ?? 'Questionnaire',
                'at' => Carbon::parse($row->submitted_at)->toDateTimeString(),
                'href' => route('inbox.show', [$row->template_id, $row->id]),
            ];
        }

        if ($templates->isNotEmpty()) {
            $events = WebhookEvent::query()
                ->whereIn('template_id', $templates->pluck('id')->all())
                ->orderByDesc('created_at')
                ->limit(60)
                ->get(['id', 'template_id', 'event', 'delivered_at', 'last_status', 'last_error', 'attempts', 'created_at']);

            foreach ($events as $event) {
                $delivered = $event->delivered_at !== null;
                $at = $delivered ? $event->delivered_at : ($event->created_at ?? $event->delivered_at);
                if (! $at) {
                    continue;
                }
                $items[] = [
                    'id' => 'webhook_'.$event->id,
                    'kind' => $delivered ? 'webhook_ok' : 'webhook_error',
                    'title' => $delivered ? 'Webhook livré' : 'Échec de livraison webhook',
                    'meta' => $event->event.($event->last_status ? ' · HTTP '.$event->last_status : '').($event->attempts > 1 ? ' · '.$event->attempts.' tentatives' : ''),
                    'templateId' => $event->template_id,
                    'templateTitle' => $titles[$event->template_id] ?? 'Questionnaire',
                    'at' => Carbon::parse($at)->toDateTimeString(),
                    'href' => route('webhooks.edit', $event->template_id),
                ];
            }
        }

        usort($items, fn ($a, $b) => strcmp($b['at'], $a['at']));

        return array_slice($items, 0, 60);
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Template $template): array
    {
        return [
            'id' => $template->id,
            'title' => $template->title,
            'description' => $template->description,
            'category' => $template->category,
            'status' => $template->status,
            'slug' => $template->slug,
            'publicUrl' => $template->status === 'publie' && $template->slug ? route('runtime.show', $template->slug) : null,
            'createdAt' => optional($template->created_at)->toDateTimeString(),
            'updatedAt' => optional($template->updated_at)->toDateTimeString(),
            'publishedAt' => optional($template->published_at)->toDateTimeString(),
            'questionCount' => count($template->schema_json['questions'] ?? []),
        ];
    }
}
