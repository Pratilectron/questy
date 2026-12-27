<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import ThemeDrawer from '@/Components/ThemeDrawer.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { THEMES, currentTheme, themeMeta } from '@/theme';
import { formatNumber, initials, monthYear } from '@/utils/format.js';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import SessionsPanel from './Partials/SessionsPanel.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    account: {
        type: Object,
        default: () => ({
            memberSince: null,
            emailVerified: false,
            templates: 0,
            published: 0,
            responses: 0,
        }),
    },
    sessions: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const tabs = [
    { id: 'profil', label: 'Profil', icon: 'user' },
    { id: 'securite', label: 'Sécurité', icon: 'shield' },
    { id: 'apparence', label: 'Apparence', icon: 'palette' },
    { id: 'donnees', label: 'Données et compte', icon: 'download' },
];

/* ---------- Apparence ---------- */

const themeOpen = ref(false);
const activeTheme = ref(currentTheme());
const activeThemeMeta = computed(() => themeMeta(activeTheme.value));

function onThemeChange(event) {
    if (event?.detail) activeTheme.value = event.detail;
}

onMounted(() => {
    activeTheme.value = currentTheme();
    window.addEventListener('templanta:theme', onThemeChange);
});

onBeforeUnmount(() => {
    window.removeEventListener('templanta:theme', onThemeChange);
});

function tabFromHash() {
    if (typeof window === 'undefined') return 'profil';
    const hash = window.location.hash.replace('#', '');
    return tabs.some((tab) => tab.id === hash) ? hash : 'profil';
}

const activeTab = ref(tabFromHash());
const tabButtons = ref([]);

async function setTab(id, focus = false) {
    activeTab.value = id;
    if (typeof window !== 'undefined') {
        window.history.replaceState(null, '', `#${id}`);
    }
    if (focus) {
        await nextTick();
        tabButtons.value[tabs.findIndex((tab) => tab.id === id)]?.focus();
    }
}

function onTabKeydown(event, index) {
    const keys = ['ArrowRight', 'ArrowLeft', 'Home', 'End'];
    if (!keys.includes(event.key)) return;
    event.preventDefault();
    let next = index;
    if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
    if (event.key === 'ArrowLeft') next = (index - 1 + tabs.length) % tabs.length;
    if (event.key === 'Home') next = 0;
    if (event.key === 'End') next = tabs.length - 1;
    setTab(tabs[next].id, true);
}
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Profil" />

        <template #header>
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                <div class="min-w-0">
                    <h1 class="q-title">Profil</h1>
                    <p class="q-hint mt-1">Gérez vos informations, la sécurité du compte et vos données.</p>
                </div>
                <Link :href="route('dashboard')" class="q-btn-secondary">
                    <AppIcon name="home" :size="18" />
                    Tableau de bord
                </Link>
            </div>
        </template>

        <div class="q-shell q-page">
            <Transition
                enter-active-class="q-fade-enter-active"
                enter-from-class="q-fade-enter-from"
                leave-active-class="q-fade-leave-active"
                leave-to-class="q-fade-leave-to"
            >
                <div v-if="page.props.flash?.success" class="q-alert q-alert-ok mb-5" role="status">
                    <AppIcon name="check-circle" :size="18" />
                    <span>{{ page.props.flash.success }}</span>
                </div>
            </Transition>

            <!-- Résumé du compte -->
            <section class="q-card overflow-hidden p-0" aria-label="Résumé du compte">
                <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:p-6">
                    <div
                        class="flex h-16 w-16 flex-none select-none items-center justify-center rounded-full border border-[var(--accent)] bg-[var(--surface-2)] text-[22px] font-semibold leading-none text-[var(--accent-text)]"
                        aria-hidden="true"
                    >
                        {{ initials(user.name) }}
                    </div>

                    <div class="min-w-0 flex-1">
                        <h2 class="break-words text-[22px] font-semibold leading-7 tracking-[-0.01em] text-[var(--ink)]">
                            {{ user.name }}
                        </h2>
                        <p class="mt-0.5 break-all text-[14px] leading-5 text-[var(--muted)]">{{ user.email }}</p>

                        <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                            <span v-if="account.emailVerified" class="q-pill q-pill-ok">
                                <AppIcon name="check-circle" :size="13" />
                                E-mail vérifié
                            </span>
                            <span v-else-if="mustVerifyEmail" class="q-pill q-pill-danger">
                                <AppIcon name="alert" :size="13" />
                                E-mail à vérifier
                            </span>
                            <span v-if="account.memberSince" class="q-pill">
                                <AppIcon name="calendar" :size="13" />
                                Membre depuis {{ monthYear(account.memberSince) }}
                            </span>
                        </div>
                    </div>
                </div>

                <dl class="grid grid-cols-3 divide-x divide-[var(--line)] border-t border-[var(--line)] bg-[var(--canvas)]">
                    <div class="flex flex-col px-3 py-4 text-center sm:px-5">
                        <dt class="order-2 mt-0.5 text-[12px] leading-4 text-[var(--muted)]">Questionnaires</dt>
                        <dd class="q-num order-1 text-[22px] font-semibold leading-7 text-[var(--ink)]">{{ formatNumber(account.templates || 0) }}</dd>
                    </div>
                    <div class="flex flex-col px-3 py-4 text-center sm:px-5">
                        <dt class="order-2 mt-0.5 text-[12px] leading-4 text-[var(--muted)]">Publiés</dt>
                        <dd class="q-num order-1 text-[22px] font-semibold leading-7 text-[var(--ink)]">{{ formatNumber(account.published || 0) }}</dd>
                    </div>
                    <div class="flex flex-col px-3 py-4 text-center sm:px-5">
                        <dt class="order-2 mt-0.5 text-[12px] leading-4 text-[var(--muted)]">Réponses reçues</dt>
                        <dd class="q-num order-1 text-[22px] font-semibold leading-7 text-[var(--ink)]">{{ formatNumber(account.responses || 0) }}</dd>
                    </div>
                </dl>
            </section>

            <!-- Onglets -->
            <div class="mt-6 border-b border-[var(--line)]">
                <div
                    class="-mb-px flex gap-0.5 overflow-x-auto sm:gap-1"
                    role="tablist"
                    aria-label="Sections du profil"
                >
                    <button
                        v-for="(tab, index) in tabs"
                        :id="`tab-${tab.id}`"
                        :key="tab.id"
                        :ref="(el) => (tabButtons[index] = el)"
                        type="button"
                        role="tab"
                        class="inline-flex min-h-[44px] flex-none items-center gap-1.5 whitespace-nowrap border-b-2 px-2 text-[13px] font-semibold transition-colors duration-150 sm:gap-2 sm:px-4 sm:text-sm"
                        :class="
                            activeTab === tab.id
                                ? 'border-[var(--accent)] text-[var(--ink)]'
                                : 'border-transparent text-[var(--muted)] hover:text-[var(--ink)]'
                        "
                        :aria-selected="activeTab === tab.id ? 'true' : 'false'"
                        :aria-controls="`panel-${tab.id}`"
                        :tabindex="activeTab === tab.id ? 0 : -1"
                        @click="setTab(tab.id)"
                        @keydown="onTabKeydown($event, index)"
                    >
                        <AppIcon :name="tab.icon" :size="17" :accent="activeTab === tab.id" />
                        {{ tab.label }}
                    </button>
                </div>
            </div>

            <!-- Panneau Profil -->
            <div
                v-show="activeTab === 'profil'"
                id="panel-profil"
                role="tabpanel"
                aria-labelledby="tab-profil"
                class="mt-5"
            >
                <div class="q-card max-w-[760px]">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                    />
                </div>
            </div>

            <!-- Panneau Sécurité -->
            <div
                v-show="activeTab === 'securite'"
                id="panel-securite"
                role="tabpanel"
                aria-labelledby="tab-securite"
                class="mt-5"
            >
                <div class="max-w-[760px] space-y-5">
                    <div class="q-card">
                        <UpdatePasswordForm />
                    </div>

                    <div class="q-card">
                        <SessionsPanel :sessions="sessions" />
                    </div>
                </div>
            </div>

            <!-- Panneau Apparence -->
            <div
                v-show="activeTab === 'apparence'"
                id="panel-apparence"
                role="tabpanel"
                aria-labelledby="tab-apparence"
                class="mt-5"
            >
                <section class="q-card max-w-[760px]" aria-labelledby="profile-theme">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 id="profile-theme" class="q-section">Thème de l’interface</h2>
                            <p class="q-hint mt-1">
                                Choisissez parmi {{ THEMES.length }} ambiances : sombres, claires, rétro ou animées.
                                Votre thème suit votre compte sur tous vos appareils et s’applique à votre espace de travail.
                                Chaque questionnaire garde son propre design, réglable dans son éditeur.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="q-btn-secondary flex-none"
                            aria-haspopup="dialog"
                            @click="themeOpen = true"
                        >
                            <AppIcon name="palette" :size="18" />
                            Changer de thème
                        </button>
                    </div>

                    <div class="mt-5 flex items-center gap-3 rounded-[var(--radius-control)] border border-[var(--line)] bg-[var(--surface-2)] p-3">
                        <span
                            class="flex h-12 w-12 flex-none overflow-hidden rounded-[10px] border border-[var(--line-strong)]"
                            aria-hidden="true"
                        >
                            <span
                                v-for="(color, i) in activeThemeMeta.swatches"
                                :key="color + i"
                                class="h-full flex-1"
                                :style="{ backgroundColor: color }"
                            ></span>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2">
                                <span class="text-[15px] font-semibold leading-5 text-[var(--ink)]">{{ activeThemeMeta.name }}</span>
                                <span class="q-pill">{{ activeThemeMeta.mode === 'dark' ? 'Sombre' : 'Clair' }}</span>
                                <span class="q-pill q-pill-accent">
                                    <AppIcon name="check" :size="13" />
                                    Actuel
                                </span>
                            </p>
                            <p class="mt-0.5 text-[13px] leading-[18px] text-[var(--muted)]">{{ activeThemeMeta.tagline }}</p>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Panneau Données et compte -->
            <div
                v-show="activeTab === 'donnees'"
                id="panel-donnees"
                role="tabpanel"
                aria-labelledby="tab-donnees"
                class="mt-5"
            >
                <div class="max-w-[760px] space-y-5">
                    <section class="q-card" aria-labelledby="profile-export">
                        <h2 id="profile-export" class="q-section">Exporter mes données</h2>
                        <p class="q-hint mt-1">
                            Téléchargez une archive JSON contenant les informations de votre compte et vos questionnaires.
                        </p>

                        <ul class="mt-4 grid gap-2 sm:grid-cols-2" role="list">
                            <li class="flex items-center gap-2 text-[13px] leading-[18px] text-[var(--ink)]">
                                <AppIcon name="check" :size="16" class="text-[var(--ok)]" />
                                Informations du compte (nom, e-mail)
                            </li>
                            <li class="flex items-center gap-2 text-[13px] leading-[18px] text-[var(--ink)]">
                                <AppIcon name="check" :size="16" class="text-[var(--ok)]" />
                                Schémas de vos questionnaires
                            </li>
                            <li class="flex items-center gap-2 text-[13px] leading-[18px] text-[var(--ink)]">
                                <AppIcon name="check" :size="16" class="text-[var(--ok)]" />
                                Réponses collectées
                            </li>
                        </ul>

                        <a :href="route('account.export')" class="q-btn-secondary mt-5">
                            <AppIcon name="download" :size="18" />
                            Télécharger l’export JSON
                        </a>
                    </section>

                    <div class="q-card border-[rgba(224,138,122,0.45)]">
                        <DeleteUserForm :account="account" />
                    </div>
                </div>
            </div>
        </div>

        <ThemeDrawer :open="themeOpen" @close="themeOpen = false" />
    </AuthenticatedLayout>
</template>
