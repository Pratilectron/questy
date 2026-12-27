<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen flex-col bg-[var(--canvas)] px-4 py-6 text-[var(--ink)] sm:px-6 sm:py-8">
        <header class="mx-auto w-full max-w-[400px]">
            <Link href="/" class="inline-flex items-center rounded-[10px] py-1">
                <ApplicationLogo />
            </Link>
        </header>

        <main class="flex flex-1 items-center justify-center py-8">
            <div class="w-full max-w-[400px]">
                <div class="q-card">
                    <slot />
                </div>
            </div>
        </main>

        <footer class="mx-auto flex w-full max-w-[400px] flex-wrap items-center justify-between gap-2 text-[13px] leading-[18px] text-[var(--muted)]">
            <span>Répondre avec ou sans compte, à votre rythme.</span>
            <Link :href="route('privacy')" class="q-link">Confidentialité</Link>
        </footer>
    </div>
</template>
