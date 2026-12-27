<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    title: { type: String, default: 'Questionnaire fermé' },
});
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-[var(--canvas)] px-4 py-10 text-[var(--ink)]">
        <Head :title="title" />

        <Link href="/" class="mb-6 flex items-center rounded-[10px] py-1">
            <ApplicationLogo />
        </Link>

        <div class="q-card w-full max-w-[520px]">
            <AppIcon name="lock" :size="20" />
            <h1 class="q-title mt-4">{{ title }}</h1>
            <p class="q-hint mt-2">Ce questionnaire n’est pas disponible pour le moment.</p>
        </div>
    </div>
</template>
