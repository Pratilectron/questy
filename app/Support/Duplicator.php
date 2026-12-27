<?php

namespace App\Support;

final class Duplicator
{
    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public static function cloneSchema(array $schema): array
    {
        $map = [];
        $questions = [];
        foreach ($schema['questions'] ?? [] as $question) {
            $oldId = (string) ($question['id'] ?? '');
            $newId = Ids::make('q');
            $map[$oldId] = $newId;
            $question['id'] = $newId;
            if (isset($question['options']) && is_array($question['options'])) {
                $options = [];
                foreach ($question['options'] as $option) {
                    $option['id'] = Ids::make('opt');
                    $options[] = $option;
                }
                $question['options'] = $options;
            }
            $questions[] = $question;
        }

        foreach ($questions as &$question) {
            if (! empty($question['logic']['whenQuestionId'])) {
                $source = $question['logic']['whenQuestionId'];
                $question['logic']['whenQuestionId'] = $map[$source] ?? $source;
            }
        }
        unset($question);

        $schema['questions'] = $questions;

        return $schema;
    }
}
