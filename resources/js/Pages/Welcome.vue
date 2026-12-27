<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
});

const page = usePage();
</script>

<template>
    <div class="q-app-bg flex min-h-screen flex-col bg-[var(--canvas)] text-[var(--ink)]">
        <Head title="Accueil" />

        <header class="border-b border-[var(--line)] bg-[var(--surface)]">
            <div class="q-shell flex h-14 items-center justify-between gap-3">
                <Link href="/" class="flex items-center rounded-[10px] py-2">
                    <ApplicationLogo />
                </Link>

                <nav v-if="canLogin" class="flex items-center gap-2" aria-label="Compte">
                    <template v-if="page.props.auth.user">
                        <Link :href="route('my-responses.index')" class="q-btn-secondary">
                            <AppIcon name="inbox" :size="18" />
                            <span class="hidden sm:inline">Mes réponses</span>
                        </Link>
                        <Link :href="route('dashboard')" class="q-btn">
                            <AppIcon name="home" :size="18" />
                            <span class="hidden sm:inline">Tableau de bord</span>
                        </Link>
                    </template>
                    <template v-else>
                        <Link :href="route('login')" class="q-btn-secondary">
                            <AppIcon name="login" :size="18" />
                            Connexion
                        </Link>
                        <Link v-if="canRegister" :href="route('register')" class="q-btn">
                            <AppIcon name="plus" :size="18" />
                            Créer un compte
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <main class="flex flex-1 items-center">
            <div class="q-shell q-page w-full">
                <div class="max-w-[640px]">
                    <h1 class="q-title">
                        Vos questionnaires, à partir d’un modèle.
                    </h1>
                    <p class="mt-4 max-w-[520px] text-[16px] leading-6 text-[var(--muted)]">
                        Créez un compte ou connectez-vous pour accéder à votre espace.
                    </p>

                    <div v-if="canLogin && !page.props.auth.user" class="mt-8 flex flex-wrap items-center gap-3">
                        <Link :href="route('login')" class="q-btn">
                            <AppIcon name="login" :size="18" />
                            Connexion
                        </Link>
                        <Link v-if="canRegister" :href="route('register')" class="q-btn-secondary">
                            <AppIcon name="plus" :size="18" />
                            Créer un compte
                        </Link>
                    </div>

                    <p class="mt-8 max-w-[46ch] text-sm leading-5 text-[var(--muted)]">
                        Répondre ne demande aucun compte. Connectez-vous pour retrouver vos réponses et reprendre vos brouillons.
                    </p>
                </div>
            </div>
        </main>

        <footer class="border-t border-[var(--line)]">
            <div class="q-shell flex flex-wrap items-center justify-between gap-2 py-4 text-[13px] leading-[18px] text-[var(--muted)]">
                <span>Templanta</span>
                <Link :href="route('privacy')" class="q-link inline-flex items-center gap-1.5">
                    <AppIcon name="shield" :size="16" />
                    Confidentialité
                </Link>
            </div>
        </footer>
    </div>
</template>
