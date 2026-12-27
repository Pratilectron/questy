<?php

namespace App\Support;

use App\Models\Template;
use Illuminate\Support\Str;

final class Slugs
{
    private const MAX_BASE_LENGTH = 40;

    private const FALLBACK = 'questionnaire';

    /**
     * Slug public unique d'un questionnaire.
     *
     * Un slug déjà publié et libre est conservé tel quel : les URL existantes
     * ne changent jamais. Sinon la base vient du titre (tronquée sur un mot),
     * avec un suffixe aléatoire en cas de collision pour rester unique quel
     * que soit le nombre de questionnaires portant le même titre.
     */
    public static function forTemplate(Template $template): string
    {
        if ($template->slug && self::isFree($template->slug, $template->id)) {
            return $template->slug;
        }

        $base = self::base($template->slug ?: $template->title);

        if (self::isFree($base, $template->id)) {
            return $base;
        }

        do {
            $candidate = $base.'-'.bin2hex(random_bytes(3));
        } while (! self::isFree($candidate, $template->id));

        return $candidate;
    }

    private static function base(string $source): string
    {
        $slug = Str::slug($source);

        if (\strlen($slug) > self::MAX_BASE_LENGTH) {
            $cut = \substr($slug, 0, self::MAX_BASE_LENGTH);
            $lastDash = \strrpos($cut, '-');
            $slug = $lastDash !== false && $lastDash >= 10 ? \substr($cut, 0, $lastDash) : $cut;
            $slug = \rtrim($slug, '-');
        }

        return $slug !== '' ? $slug : self::FALLBACK;
    }

    private static function isFree(string $slug, string $excludeId): bool
    {
        return ! Template::query()
            ->where('slug', $slug)
            ->where('id', '!=', $excludeId)
            ->exists();
    }
}
