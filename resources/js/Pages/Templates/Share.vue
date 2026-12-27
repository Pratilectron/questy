<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    template: Object,
});

const copied = ref('');
const copyFailed = ref(false);

const embedSnippet = computed(() => `<iframe src="${props.template.embedUrl}" width="100%" height="640"></iframe>`);

async function copy(value, label) {
    copied.value = '';
    copyFailed.value = false;
    try {
        await navigator.clipboard.writeText(value);
        copied.value = label;
    } catch {
        copyFailed.value = true;
    }
}
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Partager" />

        <template #header>
            <Link
                :href="route('templates.edit', template.id)"
                class="q-link inline-flex items-center gap-1.5 text-[13px] font-semibold leading-[18px]"
            >
                <AppIcon name="arrow-left" :size="16" />
                Retour à l’éditeur
            </Link>
            <h1 class="q-title mt-2">Partager — {{ template.title }}</h1>
        </template>

        <div class="q-shell q-page">
            <div class="max-w-[720px]">
                <div v-if="template.status !== 'publie' || !template.publicUrl" class="q-card">
                    <AppIcon name="link" :size="20" />
                    <p class="mt-3 text-[16px] leading-6 text-[var(--ink)]">
                        Publiez le questionnaire pour obtenir un lien public.
                    </p>
                    <Link :href="route('templates.edit', template.id)" class="q-btn-secondary mt-4">
                        <AppIcon name="edit" :size="18" />
                        Ouvrir l’éditeur
                    </Link>
                </div>

                <div v-else class="space-y-5">
                    <section class="q-card" aria-labelledby="share-public">
                        <h2 id="share-public" class="q-section">Lien public</h2>
                        <p class="q-hint mt-1">Toute personne disposant de ce lien peut répondre sans compte.</p>

                        <div class="mt-4">
                            <label class="q-label" for="share-public-url">URL publique</label>
                            <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                                <input
                                    id="share-public-url"
                                    :value="template.publicUrl"
                                    readonly
                                    class="q-field min-w-0 flex-1 font-mono text-[13px] leading-5"
                                />
                                <button
                                    type="button"
                                    class="q-btn shrink-0 self-start sm:self-auto"
                                    aria-label="Copier le lien public"
                                    @click="copy(template.publicUrl, 'lien')"
                                >
                                    <AppIcon name="copy" :size="18" />
                                    Copier
                                </button>
                            </div>
                        </div>
                    </section>

                    <section class="q-card" aria-labelledby="share-embed">
                        <h2 id="share-embed" class="q-section">Intégration</h2>
                        <p class="q-hint mt-1">Insérez le questionnaire dans une page avec ce code iframe.</p>

                        <div class="mt-4">
                            <label class="q-label" for="share-embed-code">Code d’intégration</label>
                            <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                                <input
                                    id="share-embed-code"
                                    :value="embedSnippet"
                                    readonly
                                    class="q-field min-w-0 flex-1 font-mono text-[13px] leading-5"
                                />
                                <button
                                    type="button"
                                    class="q-btn-secondary shrink-0 self-start sm:self-auto"
                                    aria-label="Copier le code d’intégration"
                                    @click="copy(embedSnippet, 'iframe')"
                                >
                                    <AppIcon name="code" :size="18" />
                                    Copier
                                </button>
                            </div>
                        </div>
                    </section>

                    <p v-if="copied" class="text-[13px] leading-[18px] text-[var(--ok)]" role="status">Copié : {{ copied }}</p>
                    <p v-if="copyFailed" class="text-[13px] leading-[18px] text-[var(--danger)]" role="alert">
                        Copie impossible. Sélectionnez le texte et copiez-le manuellement.
                    </p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
