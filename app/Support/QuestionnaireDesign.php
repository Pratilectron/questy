<?php

namespace App\Support;

/**
 * Design propre à un questionnaire, enregistré dans schema.settings :
 *  - settings.theme  : identifiant du thème de base (catalogue Themes)
 *  - settings.design : personnalisation facultative (accent, polices, arrondis, largeur)
 *
 * Le design est normalisé à l'écriture (mise à jour, import) et à la lecture
 * (aperçu, runtime) pour qu'une valeur inconnue retombe toujours sur le défaut.
 */
final class QuestionnaireDesign
{
    /**
     * Polices disponibles (les fichiers sont chargés dans resources/views/app.blade.php).
     * La valeur « theme » conserve la police du thème sélectionné.
     *
     * @var array<string, array{name: string, stack: string|null}>
     */
    public const FONTS = [
        'theme' => ['name' => 'Police du thème', 'stack' => null],
        'sora' => ['name' => 'Sora', 'stack' => '"Sora", "Segoe UI", sans-serif'],
        'fraunces' => ['name' => 'Fraunces', 'stack' => '"Fraunces", Georgia, serif'],
        'nunito' => ['name' => 'Nunito', 'stack' => '"Nunito", "Segoe UI", sans-serif'],
        'space-grotesk' => ['name' => 'Space Grotesk', 'stack' => '"Space Grotesk", "Sora", "Segoe UI", sans-serif'],
        'tahoma' => ['name' => 'Tahoma', 'stack' => 'Tahoma, Verdana, "Segoe UI", sans-serif'],
    ];

    /**
     * Arrondis disponibles. « theme » conserve les arrondis du thème.
     *
     * @var array<string, array{name: string, card: int|null, control: int|null, field: int|null}>
     */
    public const RADII = [
        'theme' => ['name' => 'Arrondi du thème', 'card' => null, 'control' => null, 'field' => null],
        'sharp' => ['name' => 'Net', 'card' => 4, 'control' => 4, 'field' => 4],
        'soft' => ['name' => 'Discret', 'card' => 12, 'control' => 8, 'field' => 8],
        'round' => ['name' => 'Arrondi', 'card' => 20, 'control' => 12, 'field' => 12],
        'pill' => ['name' => 'Très arrondi', 'card' => 28, 'control' => 999, 'field' => 18],
    ];

    /**
     * Largeur du questionnaire sur les pages publiques.
     * « standard » correspond aux largeurs historiques (640 en une question, 720 en mode page).
     *
     * @var array<string, array{name: string, single: int, page: int}>
     */
    public const WIDTHS = [
        'compact' => ['name' => 'Étroit', 'single' => 520, 'page' => 600],
        'standard' => ['name' => 'Standard', 'single' => 640, 'page' => 720],
        'wide' => ['name' => 'Large', 'single' => 820, 'page' => 900],
    ];

    public const DEFAULT_WIDTH = 'standard';

    /**
     * @return array{accent: null, fontDisplay: string, fontSans: string, radius: string, width: string}
     */
    public static function defaultDesign(): array
    {
        return [
            'accent' => null,
            'fontDisplay' => 'theme',
            'fontSans' => 'theme',
            'radius' => 'theme',
            'width' => self::DEFAULT_WIDTH,
        ];
    }

    /**
     * Normalise le thème et les options de design à partir des settings du schéma.
     *
     * @param  array<string, mixed>  $settings
     * @return array{theme: string, design: array{accent: string|null, fontDisplay: string, fontSans: string, radius: string, width: string}}
     */
    public static function resolveSettings(array $settings): array
    {
        $theme = Themes::normalize(is_string($settings['theme'] ?? null) ? $settings['theme'] : null);
        $raw = is_array($settings['design'] ?? null) ? $settings['design'] : [];
        $defaults = self::defaultDesign();

        return [
            'theme' => $theme,
            'design' => [
                'accent' => self::normalizeAccent($raw['accent'] ?? null),
                'fontDisplay' => self::normalizeChoice($raw['fontDisplay'] ?? null, self::FONTS, $defaults['fontDisplay']),
                'fontSans' => self::normalizeChoice($raw['fontSans'] ?? null, self::FONTS, $defaults['fontSans']),
                'radius' => self::normalizeChoice($raw['radius'] ?? null, self::RADII, $defaults['radius']),
                'width' => self::normalizeChoice($raw['width'] ?? null, self::WIDTHS, $defaults['width']),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $schema
     * @return array{theme: string, design: array{accent: string|null, fontDisplay: string, fontSans: string, radius: string, width: string}}
     */
    public static function resolveSchema(?array $schema): array
    {
        $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : [];

        return self::resolveSettings($settings);
    }

    /**
     * Thème retenu pour un schéma (défaut : Ardoise).
     *
     * @param  array<string, mixed>|null  $schema
     */
    public static function themeFromSchema(?array $schema): string
    {
        return self::resolveSchema($schema)['theme'];
    }

    /**
     * Écrit un thème et un design propres (et valides) dans le schéma.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public static function normalizeSchema(array $schema): array
    {
        $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : [];
        $resolved = self::resolveSettings($settings);

        $settings['theme'] = $resolved['theme'];
        $settings['design'] = $resolved['design'];
        $schema['settings'] = $settings;

        return $schema;
    }

    /**
     * Accepte #rgb ou #rrggbb (avec ou sans #) et renvoie #rrggbb en minuscules.
     */
    public static function normalizeAccent(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $hex = ltrim(trim($value), '#');
        if (preg_match('/^[0-9a-fA-F]{3}$/', $hex) === 1) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (preg_match('/^[0-9a-fA-F]{6}$/', $hex) !== 1) {
            return null;
        }

        return '#'.strtolower($hex);
    }

    /**
     * @param  array<string, mixed>  $catalog
     */
    private static function normalizeChoice(mixed $value, array $catalog, string $default): string
    {
        return is_string($value) && array_key_exists($value, $catalog) ? $value : $default;
    }
}
