<script setup>
import AppDrawer from '@/Components/AppDrawer.vue';
import AppIcon from '@/Components/AppIcon.vue';
import { THEMES, applyTheme, currentTheme, themeMeta } from '@/theme';
import { usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const page = usePage();
const active = ref(currentTheme());
const syncState = ref('');

watch(
    () => props.open,
    (value) => {
        if (value) {
            active.value = currentTheme();
            syncState.value = '';
        }
    },
);

function csrf() {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

async function choose(id) {
    active.value = applyTheme(id);
    syncState.value = '';

    if (!page.props.auth?.user) {
        return;
    }

    try {
        const response = await fetch(route('appearance.update'), {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': csrf(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ theme: active.value }),
        });
        if (!response.ok) {
            syncState.value = 'Le thème est appliqué sur cet appareil, mais n’a pas pu être enregistré sur votre compte.';
            return;
        }
        syncState.value = 'Enregistré sur votre compte';
    } catch {
        syncState.value = 'Le thème est appliqué sur cet appareil, mais n’a pas pu être enregistré sur votre compte.';
    }
}

function meta(id) {
    return themeMeta(id);
}
</script>

<template>
    <AppDrawer
        :open="open"
        title="Apparence"
        description="Choisissez l’ambiance de votre espace Templanta (tableau de bord, éditeur, profil). Le changement s’applique immédiatement ; chaque questionnaire conserve son propre design."
        @close="emit('close')"
    >
        <ul class="space-y-3" role="list">
            <li v-for="theme in THEMES" :key="theme.id">
                <button
                    type="button"
                    class="w-full rounded-[var(--radius-card)] border p-3 text-left transition-colors duration-150"
                    :class="
                        active === theme.id
                            ? 'border-[var(--accent)] bg-[var(--surface-2)] shadow-[inset_0_0_0_1px_var(--accent)]'
                            : 'border-[var(--line)] bg-[var(--surface)] hover:border-[var(--line-strong)] hover:bg-[var(--surface-2)]'
                    "
                    :aria-pressed="active === theme.id"
                    :data-theme-preview="theme.id"
                    @click="choose(theme.id)"
                >
                    <span class="flex items-start gap-3">
                        <span
                            class="flex h-12 w-12 flex-none overflow-hidden rounded-[10px] border border-[var(--line-strong)]"
                            aria-hidden="true"
                        >
                            <span
                                v-for="(color, i) in theme.swatches"
                                :key="color + i"
                                class="h-full flex-1"
                                :style="{ backgroundColor: color }"
                            ></span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="text-[15px] font-semibold leading-5 text-[var(--ink)]">{{ theme.name }}</span>
                                <span v-if="active === theme.id" class="q-pill q-pill-accent">
                                    <AppIcon name="check" :size="14" />
                                    Actuel
                                </span>
                                <span v-else-if="meta(theme.id).mode === 'dark'" class="q-pill">Sombre</span>
                                <span v-else class="q-pill">Clair</span>
                            </span>
                            <span class="mt-1 block text-[13px] leading-[18px] text-[var(--muted)]">{{ theme.tagline }}</span>
                        </span>
                    </span>
                </button>
            </li>
        </ul>

        <p v-if="syncState" class="mt-4 text-[13px] leading-[18px] text-[var(--muted)]" role="status" aria-live="polite">
            {{ syncState }}
        </p>
        <p v-else-if="!page.props.auth?.user" class="mt-4 text-[13px] leading-[18px] text-[var(--muted)]">
            Connectez-vous pour retrouver ce thème sur tous vos appareils.
        </p>
    </AppDrawer>
</template>
