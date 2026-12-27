<?php

namespace App\Support;

final class Synthesis
{
    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $answers
     * @return array<string, mixed>
     */
    public static function build(array $schema, array $answers): array
    {
        $themeScores = [];
        $themeCounts = [];
        $keyAnswers = [];
        $verbatim = [];

        foreach (Logic::visibleQuestions($schema, $answers) as $question) {
            $id = $question['id'];
            if (! array_key_exists($id, $answers) || $answers[$id] === null || $answers[$id] === '') {
                continue;
            }
            $value = $answers[$id];
            $type = $question['type'] ?? '';
            $label = $question['label'] ?? $id;

            if ($type === 'texte_long' && is_string($value) && trim($value) !== '') {
                $verbatim[] = ['question' => $label, 'text' => $value];
            } else {
                $keyAnswers[] = ['question' => $label, 'answer' => self::display($question, $value)];
            }

            $theme = $question['theme'] ?? null;
            $score = self::score($question, $value);
            if ($theme && $score !== null) {
                $themeScores[$theme] = ($themeScores[$theme] ?? 0) + $score;
                $themeCounts[$theme] = ($themeCounts[$theme] ?? 0) + 1;
            }
            if (is_array($question['options'] ?? null) && is_array($value)) {
                foreach ($question['options'] as $option) {
                    if (in_array($option['id'], $value, true) && isset($option['theme'], $option['score'])) {
                        $optTheme = $option['theme'];
                        $themeScores[$optTheme] = ($themeScores[$optTheme] ?? 0) + (float) $option['score'];
                        $themeCounts[$optTheme] = ($themeCounts[$optTheme] ?? 0) + 1;
                    }
                }
            }
        }

        usort($verbatim, fn ($a, $b) => mb_strlen($b['text']) <=> mb_strlen($a['text']));

        $normalized = [];
        foreach ($themeScores as $theme => $total) {
            $normalized[$theme] = round($total / max(1, $themeCounts[$theme]), 2);
        }

        $summary = 'Réponse soumise.';
        if ($normalized !== []) {
            $parts = [];
            foreach ($normalized as $theme => $score) {
                $parts[] = $theme.' : '.$score;
            }
            $summary = 'Scores par thème — '.implode(', ', $parts).'.';
        }
        if ($verbatim !== []) {
            $summary .= ' Un commentaire libre a été fourni.';
        }

        return [
            'themeScores' => $normalized,
            'keyAnswers' => $keyAnswers,
            'verbatim' => $verbatim,
            'summary' => $summary,
        ];
    }

    /**
     * @param  array<string, mixed>  $question
     */
    private static function score(array $question, mixed $value): ?float
    {
        $type = $question['type'] ?? '';
        if ($type === 'echelle' && is_numeric($value)) {
            return (float) $value;
        }
        if ($type === 'oui_non') {
            return $value === 'oui' ? 1.0 : 0.0;
        }
        if ($type === 'choix_unique') {
            foreach ($question['options'] ?? [] as $option) {
                if (($option['id'] ?? '') === $value && isset($option['score'])) {
                    return (float) $option['score'];
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $question
     */
    private static function display(array $question, mixed $value): string
    {
        if (($question['type'] ?? '') === 'oui_non') {
            return $value === 'oui' ? 'Oui' : 'Non';
        }
        if (is_array($value)) {
            $labels = [];
            foreach ($question['options'] ?? [] as $option) {
                if (in_array($option['id'], $value, true)) {
                    $labels[] = $option['label'];
                }
            }

            return implode(', ', $labels);
        }
        foreach ($question['options'] ?? [] as $option) {
            if (($option['id'] ?? '') === $value) {
                return (string) $option['label'];
            }
        }

        return (string) $value;
    }
}
