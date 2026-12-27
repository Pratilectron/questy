<?php

namespace App\Support;

final class Themes
{
    public const DEFAULT = 'ardoise';

    /**
     * Catalogue des thèmes disponibles (les couleurs sont définies dans resources/css/app.css).
     *
     * @var array<string, array{name: string, tagline: string, mode: string, themeColor: string, swatches: list<string>}>
     */
    public const ALL = [
        'ardoise' => [
            'name' => 'Ardoise',
            'tagline' => 'Sombre et posé, accent terre cuite.',
            'mode' => 'dark',
            'themeColor' => '#121417',
            'swatches' => ['#121417', '#1a1d21', '#c46a4a', '#f2f0eb'],
        ],
        'cassette' => [
            'name' => 'Cassette',
            'tagline' => 'Rétro analogique, brun chaud et orange ambré.',
            'mode' => 'dark',
            'themeColor' => '#1d1712',
            'swatches' => ['#1d1712', '#2a2119', '#e58a3a', '#f4e7cf'],
        ],
        'cocon' => [
            'name' => 'Cocon',
            'tagline' => 'Doux et enveloppant, crème et terracotta.',
            'mode' => 'light',
            'themeColor' => '#f4ede4',
            'swatches' => ['#f4ede4', '#fffaf3', '#b9633f', '#3d3028'],
        ],
        'mirage' => [
            'name' => 'Mirage',
            'tagline' => 'Vitré et brillant, esprit Web 2.0.',
            'mode' => 'light',
            'themeColor' => '#dfeaf5',
            'swatches' => ['#dfeaf5', '#ffffff', '#2f7fd1', '#13263d'],
        ],
        'brume' => [
            'name' => 'Brume',
            'tagline' => 'Clair, calme et aéré, bleu ardoise.',
            'mode' => 'light',
            'themeColor' => '#eef1f4',
            'swatches' => ['#eef1f4', '#ffffff', '#5b7c99', '#1f2a33'],
        ],
        'aurore' => [
            'name' => 'Aurore',
            'tagline' => 'Nuit polaire, halos animés et verre dépoli.',
            'mode' => 'dark',
            'themeColor' => '#0c0f1c',
            'swatches' => ['#0c0f1c', '#161a2e', '#e9a45b', '#eef0fa'],
        ],
        'papier' => [
            'name' => 'Papier',
            'tagline' => 'Éditorial minimal, ivoire et brique.',
            'mode' => 'light',
            'themeColor' => '#f7f4ec',
            'swatches' => ['#f7f4ec', '#fffdf8', '#9a3b26', '#1e1c18'],
        ],
    ];

    /**
     * @return list<string>
     */
    public static function ids(): array
    {
        return array_keys(self::ALL);
    }

    public static function isValid(?string $id): bool
    {
        return is_string($id) && array_key_exists($id, self::ALL);
    }

    public static function normalize(?string $id): string
    {
        return self::isValid($id) ? $id : self::DEFAULT;
    }

    /**
     * @return array{name: string, tagline: string, mode: string, themeColor: string, swatches: list<string>}
     */
    public static function meta(?string $id): array
    {
        return self::ALL[self::normalize($id)];
    }
}
