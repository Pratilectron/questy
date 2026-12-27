<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { formatNumber, plural, relativeTime } from '@/utils/format.js';
import { Link } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
    item: { type: Object, required: true },
});
const emit = defineEmits(['duplicate', 'remove', 'copy']);

const open = ref(false);
const menuWrap = ref(null);
const menuEl = ref(null);

const sparkMax = computed(() => Math.max(1, ...(props.item.spark || [])));
const published = computed(() => props.item.status === 'publie');

function toggle() {
    open.value = !open.value;
    if (open.value) focusFirst();
}

function close(focusTrigger = false) {
    if (!open.value) return;
    open.value = false;
    if (focusTrigger) {
        nextTick(() => menuWrap.value?.querySelector('button[aria-haspopup="menu"]')?.focus());
    }
}

function onDocumentPointer(event) {
    if (open.value && menuWrap.value && !menuWrap.value.contains(event.target)) {
        close();
    }
}

function onDocumentKey(event) {
    if (event.key === 'Escape') close(true);
}

watch(open, (value) => {
    if (value) {
        document.addEventListener('pointerdown', onDocumentPointer);
        document.addEventListener('keydown', onDocumentKey);
    } else {
        document.removeEventListener('pointerdown', onDocumentPointer);
        document.removeEventListener('keydown', onDocumentKey);
    }
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onDocumentPointer);
    document.removeEventListener('keydown', onDocumentKey);
});

function onMenuKeydown(event) {
    if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
    const items = [...(menuEl.value?.querySelectorAll('[role="menuitem"]') || [])];
    if (items.length === 0) return;
    event.preventDefault();
    const current = items.indexOf(document.activeElement);
    const next = event.key === 'ArrowDown'
        ? (current + 1) % items.length
        : (current - 1 + items.length) % items.length;
    items[next].focus();
}

function focusFirst() {
    nextTick(() => menuEl.value?.querySelector('[role="menuitem"]')?.focus());
}

function act(action) {
    close();
    if (action === 'duplicate') emit('duplicate', props.item);
    if (action === 'remove') emit('remove', props.item);
    if (action === 'copy') emit('copy', props.item);
}
</script>

<template>
    <article class="q-card q-card-compact relative sm:p-5">
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="q-pill" :class="published ? 'q-pill-ok' : ''">
                        {{ published ? 'Publié' : 'Brouillon' }}
                    </span>
                    <span v-if="item.category" class="q-pill">{{ item.category }}</span>
                </div>
                <h3 class="mt-2 break-words text-[16px] font-semibold leading-6 text-[var(--ink)]">
                    {{ item.title }}
                </h3>
                <p v-if="item.description" class="q-clamp-2 mt-1 text-sm leading-5 text-[var(--muted)]">
                    {{ item.description }}
                </p>
            </div>

            <div ref="menuWrap" class="relative flex-none">
                <button
                    type="button"
                    class="q-tool-btn border border-[var(--line)]"
                    aria-haspopup="menu"
                    :aria-expanded="open ? 'true' : 'false'"
                    :aria-label="`Actions pour ${item.title}`"
                    @click="toggle"
                >
                    <AppIcon name="more" :size="18" />
                </button>

                <div
                    v-if="open"
                    ref="menuEl"
                    class="absolute right-0 top-full z-30 mt-1 w-60 max-w-[calc(100vw-56px)] rounded-[12px] border border-[var(--line-strong)] bg-[var(--surface-2)] p-1.5 shadow-[var(--shadow)]"
                    role="menu"
                    :aria-label="`Actions pour ${item.title}`"
                    @keydown="onMenuKeydown"
                >
                    <Link :href="route('templates.share', item.id)" role="menuitem" class="flex w-full items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium leading-[18px] text-[var(--ink)] hover:bg-[var(--surface)] focus:bg-[var(--surface)]" @click="close()">
                        <AppIcon name="share" :size="16" />
                        Partager
                    </Link>
                    <button v-if="item.publicUrl" type="button" role="menuitem" class="flex w-full items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium leading-[18px] text-[var(--ink)] hover:bg-[var(--surface)] focus:bg-[var(--surface)]" @click="act('copy')">
                        <AppIcon name="link" :size="16" />
                        Copier le lien public
                    </button>
                    <a v-if="item.publicUrl" :href="item.publicUrl" target="_blank" rel="noopener noreferrer" role="menuitem" class="flex w-full items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium leading-[18px] text-[var(--ink)] hover:bg-[var(--surface)] focus:bg-[var(--surface)]" @click="close()">
                        <AppIcon name="external" :size="16" />
                        Ouvrir le lien public
                    </a>
                    <div class="my-1.5 border-t border-[var(--line)]" role="separator"></div>
                    <Link :href="route('inbox.index', item.id)" role="menuitem" class="flex w-full items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium leading-[18px] text-[var(--ink)] hover:bg-[var(--surface)] focus:bg-[var(--surface)]" @click="close()">
                        <AppIcon name="inbox" :size="16" />
                        Réponses
                    </Link>
                    <Link :href="route('stats.show', item.id)" role="menuitem" class="flex w-full items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium leading-[18px] text-[var(--ink)] hover:bg-[var(--surface)] focus:bg-[var(--surface)]" @click="close()">
                        <AppIcon name="stats" :size="16" />
                        Statistiques
                    </Link>
                    <Link :href="route('webhooks.edit', item.id)" role="menuitem" class="flex w-full items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium leading-[18px] text-[var(--ink)] hover:bg-[var(--surface)] focus:bg-[var(--surface)]" @click="close()">
                        <AppIcon name="webhook" :size="16" />
                        Webhooks
                    </Link>
                    <a :href="route('templates.export', item.id)" download role="menuitem" class="flex w-full items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium leading-[18px] text-[var(--ink)] hover:bg-[var(--surface)] focus:bg-[var(--surface)]" @click="close()">
                        <AppIcon name="download" :size="16" />
                        Exporter le JSON
                    </a>
                    <button type="button" role="menuitem" class="flex w-full items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium leading-[18px] text-[var(--ink)] hover:bg-[var(--surface)] focus:bg-[var(--surface)]" @click="act('duplicate')">
                        <AppIcon name="duplicate" :size="16" />
                        Dupliquer
                    </button>
                    <div class="my-1.5 border-t border-[var(--line)]" role="separator"></div>
                    <button type="button" role="menuitem" class="flex w-full items-center gap-2.5 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-semibold leading-[18px] text-[var(--danger)] hover:bg-[var(--danger-hover)] focus:bg-[var(--danger-hover)]" @click="act('remove')">
                        <AppIcon name="trash" :size="16" />
                        Supprimer
                    </button>
                </div>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-end justify-between gap-x-5 gap-y-3">
            <dl class="grid flex-1 grid-cols-2 gap-x-5 gap-y-2 sm:grid-cols-4">
                <div>
                    <dt class="text-[12px] leading-4 text-[var(--muted)]">Réponses</dt>
                    <dd class="q-num mt-0.5 text-[15px] font-semibold leading-5 text-[var(--ink)]">
                        {{ formatNumber(item.responses || 0) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[12px] leading-4 text-[var(--muted)]">Dernière réponse</dt>
                    <dd class="mt-0.5 truncate text-[13px] leading-5 text-[var(--ink)]">
                        {{ item.lastResponseAt ? relativeTime(item.lastResponseAt) : 'Aucune' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[12px] leading-4 text-[var(--muted)]">Questions</dt>
                    <dd class="q-num mt-0.5 text-[15px] font-semibold leading-5 text-[var(--ink)]">
                        {{ formatNumber(item.questionCount || 0) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[12px] leading-4 text-[var(--muted)]">Mis à jour</dt>
                    <dd class="mt-0.5 truncate text-[13px] leading-5 text-[var(--ink)]">
                        {{ relativeTime(item.updatedAt) }}
                    </dd>
                </div>
            </dl>

            <div
                v-if="item.spark?.length"
                class="flex h-8 w-[88px] flex-none items-end gap-[3px]"
                aria-hidden="true"
                :title="`Réponses des 14 derniers jours : ${plural((item.spark || []).reduce((sum, n) => sum + n, 0), 'réponse', 'réponses')}`"
            >
                <span
                    v-for="(count, index) in item.spark"
                    :key="index"
                    class="min-h-[2px] flex-1 rounded-[2px]"
                    :class="count > 0 ? 'bg-[var(--accent)]' : 'bg-[rgba(110,118,128,0.38)]'"
                    :style="{ height: `${Math.max(3, Math.round((count / sparkMax) * 100))}%` }"
                ></span>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <Link :href="route('templates.edit', item.id)" class="q-btn">
                <AppIcon name="edit" :size="18" />
                Modifier
            </Link>
            <Link :href="route('templates.preview', item.id)" class="q-btn-secondary">
                <AppIcon name="preview" :size="18" />
                Aperçu
            </Link>
            <Link :href="route('inbox.index', item.id)" class="q-btn-secondary">
                <AppIcon name="inbox" :size="18" />
                Réponses
            </Link>
        </div>
    </article>
</template>
