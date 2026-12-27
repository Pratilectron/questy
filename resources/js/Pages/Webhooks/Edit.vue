<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import InputError from '@/Components/InputError.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDateTime } from '@/utils/format.js';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    template: Object,
    endpoint: Object,
    events: Array,
});

const page = usePage();
const form = useForm({
    url: props.endpoint?.url || '',
    enabled: props.endpoint?.enabled ?? true,
});
const copied = ref(false);
const copyFailed = ref(false);
const retrying = ref(null);

async function copySecret() {
    copied.value = false;
    copyFailed.value = false;
    try {
        await navigator.clipboard.writeText(props.endpoint.secret);
        copied.value = true;
    } catch {
        copyFailed.value = true;
    }
}

function retry(event) {
    retrying.value = event.id;
    router.post(
        route('webhooks.retry', [props.template.id, event.id]),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                retrying.value = null;
            },
        },
    );
}
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Webhooks" />

        <template #header>
            <Link
                :href="route('templates.edit', template.id)"
                class="q-link inline-flex items-center gap-1.5 text-[13px] font-semibold leading-[18px]"
            >
                <AppIcon name="arrow-left" :size="16" />
                Retour à l’éditeur
            </Link>
            <h1 class="q-title mt-2">Webhooks — {{ template.title }}</h1>
        </template>

        <div class="q-shell q-page">
            <div v-if="page.props.flash?.success" class="q-alert q-alert-ok mb-5 max-w-[720px]" role="status">
                <AppIcon name="check-circle" :size="18" />
                <span>{{ page.props.flash.success }}</span>
            </div>

            <div class="max-w-[720px] space-y-5">
                <section class="q-card" aria-labelledby="webhook-config">
                    <h2 id="webhook-config" class="q-section">Configuration</h2>

                    <form class="mt-4 space-y-5" @submit.prevent="form.put(route('webhooks.update', template.id))">
                        <div>
                            <label class="q-label" for="webhook-url">URL</label>
                            <input
                                id="webhook-url"
                                v-model="form.url"
                                type="url"
                                class="q-field mt-2"
                                placeholder="https://exemple.fr/webhook"
                                autocomplete="off"
                                :aria-invalid="form.errors.url ? 'true' : undefined"
                            />
                            <p class="q-hint mt-2">
                                Les URL Discord (<code>discord.com/api/webhooks/…</code>) reçoivent automatiquement un message lisible.
                            </p>
                            <InputError class="mt-2" :message="form.errors.url" />
                        </div>

                        <label class="q-check-label" for="webhook-enabled">
                            <input id="webhook-enabled" v-model="form.enabled" type="checkbox" class="q-check" />
                            <span class="font-medium">Activé</span>
                        </label>

                        <div v-if="endpoint?.secret" class="q-divider pt-5">
                            <p id="webhook-secret-label" class="q-label">Secret HMAC</p>
                            <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-start">
                                <code
                                    class="min-w-0 flex-1 break-all rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)] px-3 py-2.5 font-mono text-[13px] leading-5 text-[var(--ink)]"
                                    aria-labelledby="webhook-secret-label"
                                >{{ endpoint.secret }}</code>
                                <button
                                    type="button"
                                    class="q-btn-secondary shrink-0 self-start"
                                    :aria-label="copied ? 'Secret copié' : 'Copier le secret HMAC'"
                                    @click="copySecret"
                                >
                                    <AppIcon :name="copied ? 'check' : 'copy'" :size="18" />
                                    {{ copied ? 'Copié' : 'Copier' }}
                                </button>
                            </div>
                            <p v-if="copied" class="mt-2 text-[13px] leading-[18px] text-[var(--ok)]" role="status">Secret copié.</p>
                            <p v-if="copyFailed" class="mt-2 text-[13px] leading-[18px] text-[var(--danger)]" role="alert">
                                Copie impossible. Sélectionnez le secret et copiez-le manuellement.
                            </p>
                        </div>

                        <div>
                            <button type="submit" class="q-btn" :disabled="form.processing">
                                <AppIcon name="check" :size="18" />
                                {{ form.processing ? 'Enregistrement…' : 'Enregistrer' }}
                            </button>
                        </div>
                    </form>
                </section>

                <section aria-labelledby="webhook-journal">
                    <h2 id="webhook-journal" class="q-section">Journal</h2>

                    <div v-if="!events?.length" class="q-card q-card-compact mt-3">
                        <p class="q-hint">Aucune livraison pour le moment.</p>
                    </div>

                    <ul v-else class="mt-3 space-y-3">
                        <li v-for="event in events" :key="event.id" class="q-card q-card-compact sm:p-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5">
                                        <code class="break-all font-mono text-[13px] font-semibold leading-[18px] text-[var(--ink)]">{{ event.event }}</code>
                                        <span v-if="event.deliveredAt" class="q-pill q-pill-ok">livré</span>
                                        <span v-else-if="event.lastError" class="q-pill q-pill-danger">échec</span>
                                        <span v-else class="q-pill">en attente</span>
                                    </div>

                                    <p class="mt-1.5 flex flex-wrap gap-x-3 gap-y-1 text-[13px] leading-[18px] text-[var(--muted)]">
                                        <span v-if="event.createdAt">{{ formatDateTime(event.createdAt) }}</span>
                                        <span class="q-num">tentatives {{ event.attempts }}</span>
                                        <span v-if="event.lastStatus" class="q-num">statut {{ event.lastStatus }}</span>
                                    </p>

                                    <p v-if="!event.deliveredAt && event.lastError" class="mt-1.5 break-words text-[13px] leading-[18px] text-[var(--danger)]">
                                        {{ event.lastError }}
                                    </p>
                                </div>

                                <button
                                    v-if="!event.deliveredAt"
                                    type="button"
                                    class="q-btn-secondary shrink-0 self-start"
                                    :disabled="retrying === event.id"
                                    @click="retry(event)"
                                >
                                    <AppIcon name="refresh" :size="18" />
                                    {{ retrying === event.id ? 'Envoi…' : 'Réessayer' }}
                                </button>
                            </div>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
