<?php

namespace App\Support;

final class Logic
{
    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $answers
     * @return list<array<string, mixed>>
     */
    public static function visibleQuestions(array $schema, array $answers): array
    {
        $visible = [];
        foreach ($schema['questions'] ?? [] as $question) {
            if (self::isVisible($question, $answers)) {
                $visible[] = $question;
            }
        }

        return $visible;
    }

    /**
     * @param  array<string, mixed>  $question
     * @param  array<string, mixed>  $answers
     */
    public static function isVisible(array $question, array $answers): bool
    {
        $logic = $question['logic'] ?? null;
        if (! is_array($logic) || empty($logic['whenQuestionId'])) {
            return true;
        }

        $source = $answers[$logic['whenQuestionId']] ?? null;
        $matched = false;
        if (array_key_exists('whenEquals', $logic)) {
            $matched = self::equals($source, $logic['whenEquals']);
        } elseif (isset($logic['whenIn']) && is_array($logic['whenIn'])) {
            foreach ($logic['whenIn'] as $expected) {
                if (self::equals($source, $expected)) {
                    $matched = true;
                    break;
                }
            }
        }

        $action = $logic['action'] ?? 'show';

        return $action === 'hide' ? ! $matched : $matched;
    }

    private static function equals(mixed $actual, mixed $expected): bool
    {
        if (is_array($actual)) {
            return in_array($expected, $actual, true);
        }

        return (string) $actual === (string) $expected;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return list<string>
     */
    public static function publishErrors(array $schema, string $title): array
    {
        $errors = [];
        if (trim($title) === '') {
            $errors[] = 'Le titre est obligatoire.';
        }
        $questions = $schema['questions'] ?? [];
        if ($questions === []) {
            $errors[] = 'Ajoutez au moins une question.';
        }
        $ids = [];
        foreach ($questions as $index => $question) {
            $id = $question['id'] ?? '';
            $ids[$id] = $index;
            $type = $question['type'] ?? '';
            if (in_array($type, ['choix_unique', 'choix_multiple'], true) && count($question['options'] ?? []) < 2) {
                $errors[] = 'Chaque question à choix doit avoir au moins deux options.';
            }
            $logic = $question['logic'] ?? null;
            if (is_array($logic) && ! empty($logic['whenQuestionId'])) {
                $source = $logic['whenQuestionId'];
                if (! isset($ids[$source]) || $ids[$source] >= $index) {
                    $errors[] = 'Une condition doit viser une question précédente.';
                }
            }
        }

        return array_values(array_unique($errors));
    }
}
