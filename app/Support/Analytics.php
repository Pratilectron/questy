<?php

namespace App\Support;

use App\Models\FormEvent;
use App\Models\FormSession;
use App\Models\Response as FormResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class Analytics
{
    public static function deviceClass(Request $request): string
    {
        $ua = strtolower((string) $request->userAgent());
        if (str_contains($ua, 'ipad') || str_contains($ua, 'tablet')) {
            return 'tablette';
        }
        if (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone')) {
            return 'mobile';
        }
        if ($ua === '') {
            return 'autre';
        }

        return 'bureau';
    }

    public static function country(Request $request): ?string
    {
        $header = $request->header('CF-IPCountry') ?: $request->header('X-Country-Code');
        if (is_string($header) && preg_match('/^[A-Z]{2}$/', strtoupper($header))) {
            return strtoupper($header);
        }

        return null;
    }

    public static function visitorKey(Request $request): string
    {
        $existing = $request->cookie('questy_visitor');
        if (is_string($existing) && preg_match('/^[a-f0-9]{32}$/', $existing)) {
            return $existing;
        }

        return bin2hex(random_bytes(16));
    }

    public static function record(string $sessionId, string $templateId, string $type, ?string $questionId = null): void
    {
        FormEvent::query()->create([
            'id' => Ids::make('evt'),
            'session_id' => $sessionId,
            'template_id' => $templateId,
            'type' => $type,
            'question_id' => $questionId,
            'created_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function stats(string $templateId, array $schema, string $period = 'tout'): array
    {
        $from = match ($period) {
            '7j' => now()->subDays(7),
            '30j' => now()->subDays(30),
            default => null,
        };

        $sessions = FormSession::query()
            ->where('template_id', $templateId)
            ->where('is_preview', false)
            ->when($from, fn ($q) => $q->where('viewed_at', '>=', $from))
            ->get();

        $views = $sessions->count();
        $uniqueVisitors = $sessions->pluck('visitor_key')->filter()->unique()->count();
        if ($uniqueVisitors === 0) {
            $uniqueVisitors = $views;
        }
        $starts = $sessions->whereNotNull('started_at')->count();
        $submitted = FormResponse::query()
            ->where('template_id', $templateId)
            ->where('is_preview', false)
            ->where('status', 'soumise')
            ->when($from, fn ($q) => $q->where('submitted_at', '>=', $from))
            ->get();
        $completes = $submitted->count();
        $completion = $starts > 0 ? round($completes / $starts, 4) : null;
        $viewToStart = $views > 0 ? round($starts / $views, 4) : null;

        $dropoff = [];
        $highest = null;
        foreach ($schema['questions'] ?? [] as $question) {
            $qid = $question['id'];
            $reached = FormEvent::query()
                ->where('template_id', $templateId)
                ->where('type', 'question_shown')
                ->where('question_id', $qid)
                ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
                ->distinct('session_id')
                ->count('session_id');
            $answered = FormEvent::query()
                ->where('template_id', $templateId)
                ->where('type', 'question_answered')
                ->where('question_id', $qid)
                ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
                ->distinct('session_id')
                ->count('session_id');
            $drops = $sessions
                ->filter(fn ($session) => $session->last_question_id === $qid && $session->submitted_at === null)
                ->count();
            $rate = $reached > 0 ? round($drops / $reached, 4) : null;
            $row = [
                'id' => $qid,
                'label' => $question['label'] ?? $qid,
                'reached' => $reached,
                'answered' => $answered,
                'drops' => $drops,
                'rate' => $rate,
            ];
            $dropoff[] = $row;
            if ($highest === null || ($rate ?? -1) > ($highest['rate'] ?? -1)) {
                $highest = $row;
            }
        }

        $devices = $sessions->groupBy('device_class')->map->count();
        $knownCountries = $sessions->pluck('country_code')->filter();
        $countries = $knownCountries->isEmpty() ? null : $sessions->groupBy('country_code')->map->count();

        $durations = $submitted
            ->filter(fn ($row) => $row->started_at && $row->submitted_at)
            ->map(fn ($row) => $row->started_at->diffInSeconds($row->submitted_at))
            ->sort()
            ->values();
        $median = null;
        $average = null;
        if ($durations->isNotEmpty()) {
            $median = $durations[(int) floor(($durations->count() - 1) / 2)];
            $average = (int) round($durations->avg());
        }

        $daily = [];
        foreach ($submitted as $row) {
            if (! $row->submitted_at) {
                continue;
            }
            $day = Carbon::parse($row->submitted_at)->timezone('Europe/Paris')->toDateString();
            $daily[$day] = ($daily[$day] ?? 0) + 1;
        }
        ksort($daily);

        return [
            'views' => $views,
            'uniqueVisitors' => $uniqueVisitors,
            'starts' => $starts,
            'completes' => $completes,
            'completionRate' => $completion,
            'viewToStart' => $viewToStart,
            'dropoff' => $dropoff,
            'highestDropoffId' => $highest['id'] ?? null,
            'devices' => $devices,
            'countries' => $countries,
            'medianSeconds' => $median,
            'averageSeconds' => $average,
            'daily' => $daily,
            'answers' => self::answerSummaries($schema, $submitted),
            'updatedAt' => now()->timezone('Europe/Paris')->format('H:i'),
            'period' => $period,
            'empty' => $views === 0,
        ];
    }

    /**
     * @param  Collection<int, FormResponse>  $submitted
     * @return list<array<string, mixed>>
     */
    private static function answerSummaries(array $schema, $submitted): array
    {
        $summaries = [];
        foreach ($schema['questions'] ?? [] as $question) {
            $type = $question['type'] ?? '';
            if (! in_array($type, ['choix_unique', 'choix_multiple', 'oui_non', 'echelle', 'nombre'], true)) {
                continue;
            }
            $values = [];
            foreach ($submitted as $row) {
                $value = $row->answers_json[$question['id']] ?? null;
                if ($value === null || $value === '' || $value === []) {
                    continue;
                }
                $values[] = $value;
            }
            if ($type === 'nombre' || $type === 'echelle') {
                $numbers = array_map('floatval', array_filter($values, 'is_numeric'));
                $summaries[] = [
                    'id' => $question['id'],
                    'label' => $question['label'] ?? $question['id'],
                    'kind' => 'average',
                    'average' => $numbers === [] ? null : round(array_sum($numbers) / count($numbers), 2),
                    'count' => count($numbers),
                ];

                continue;
            }
            $counts = [];
            foreach ($values as $value) {
                foreach ((array) $value as $item) {
                    $counts[(string) $item] = ($counts[(string) $item] ?? 0) + 1;
                }
            }
            $total = max(1, count($values));
            $options = [];
            if ($type === 'oui_non') {
                foreach (['oui' => 'Oui', 'non' => 'Non'] as $id => $label) {
                    $count = $counts[$id] ?? 0;
                    $options[] = ['label' => $label, 'count' => $count, 'percent' => round($count / $total, 4)];
                }
            } else {
                foreach ($question['options'] ?? [] as $option) {
                    $count = $counts[$option['id']] ?? 0;
                    $options[] = ['label' => $option['label'], 'count' => $count, 'percent' => round($count / $total, 4)];
                }
            }
            $summaries[] = [
                'id' => $question['id'],
                'label' => $question['label'] ?? $question['id'],
                'kind' => 'counts',
                'options' => $options,
            ];
        }

        return $summaries;
    }
}
