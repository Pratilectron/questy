<!DOCTYPE html>
@php
    // Un questionnaire porte son propre thème : sur les pages du runtime, il prime
    // sur le thème de l'application (qui reste inchangé pour le reste du site).
    $isRuntime = ($page['component'] ?? null) === 'Runtime/Show';
    $runtimeDesign = $isRuntime
        ? \App\Support\QuestionnaireDesign::resolveSchema($page['props']['template']['schema'] ?? null)
        : null;
    $themeCookie = request()->cookie('templanta_theme');
    $themeUser = auth()->user()?->theme;
    $themeInitial = $runtimeDesign
        ? $runtimeDesign['theme']
        : \App\Support\Themes::normalize(is_string($themeUser) ? $themeUser : (is_string($themeCookie) ? $themeCookie : null));
    $themeColor = \App\Support\Themes::meta($themeInitial)['themeColor'];
@endphp
<html lang="fr" data-theme="{{ $themeInitial }}" @if ($isRuntime) data-runtime-theme="1" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="{{ $themeColor }}" id="theme-color-meta">

        <title inertia>Templanta</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fraunces:500,600,700|nunito:500,600,700,800|sora:400,500,600,700|space-grotesk:500,600,700" rel="stylesheet" />

        <script>
            (function () {
                // Applique le thème avant le premier rendu pour éviter tout flash.
                // Sur un questionnaire, le thème du questionnaire prime (déjà posé par le serveur).
                try {
                    if (document.documentElement.hasAttribute('data-runtime-theme')) { return; }
                    var stored = window.localStorage.getItem('templanta_theme');
                    var known = ['ardoise', 'cassette', 'cocon', 'mirage', 'brume', 'aurore', 'papier'];
                    if (stored && known.indexOf(stored) !== -1) {
                        document.documentElement.setAttribute('data-theme', stored);
                        var meta = document.getElementById('theme-color-meta');
                        var colors = { ardoise: '#121417', cassette: '#1d1712', cocon: '#f4ede4', mirage: '#dfeaf5', brume: '#eef1f4', aurore: '#0c0f1c', papier: '#f7f4ec' };
                        if (meta && colors[stored]) { meta.setAttribute('content', colors[stored]); }
                    }
                } catch (e) {}
            })();
        </script>

        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="antialiased">
        @inertia
    </body>
</html>
