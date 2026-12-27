<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-screen bg-[var(--canvas)] text-[var(--ink)]">
        <Head title="Confidentialité" />

        <header class="border-b border-[var(--line)]">
            <div class="q-shell flex h-14 items-center">
                <Link href="/" class="flex items-center rounded-[10px] py-2">
                    <ApplicationLogo />
                </Link>
            </div>
        </header>

        <main class="q-shell q-page">
            <article class="q-reading">
                <h1 class="q-title">Confidentialité</h1>

                <div class="mt-6 space-y-4 text-[16px] leading-7 text-[var(--ink)]">
                    <p>
                        Templanta conserve les réponses pendant la durée indiquée sur chaque questionnaire,
                        12 mois par défaut. Les éditeurs peuvent exporter ou supprimer les réponses.
                        Les répondants peuvent demander l’export ou la suppression auprès de l’éditeur.
                    </p>
                    <p>
                        Aucun compte n’est requis pour répondre. Un jeton de reprise est stocké dans un cookie
                        afin de reprendre un questionnaire interrompu.
                    </p>
                </div>

                <div class="q-divider mt-8 pt-6">
                    <Link href="/" class="q-link inline-flex items-center gap-1.5 text-sm font-medium">
                        <AppIcon name="arrow-left" :size="18" />
                        Retour
                    </Link>
                </div>
            </article>
        </main>
    </div>
</template>
