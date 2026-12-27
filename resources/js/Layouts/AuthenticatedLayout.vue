<script setup>
import { ref, watch } from 'vue';
import AppIcon from '@/Components/AppIcon.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ThemeDrawer from '@/Components/ThemeDrawer.vue';
import { initials } from '@/utils/format.js';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const showingNavigationDropdown = ref(false);
const themeOpen = ref(false);

watch(
    () => page.url,
    () => {
        showingNavigationDropdown.value = false;
    },
);
</script>

<template>
    <div class="q-app-bg flex min-h-screen flex-col bg-[var(--canvas)] text-[var(--ink)]">
        <header class="border-b border-[var(--line)] bg-[var(--surface)]">
            <div class="q-shell flex h-14 items-center justify-between gap-2 sm:gap-3">
                <div class="flex min-w-0 items-center gap-1 sm:gap-3">
                    <Link
                        :href="route('dashboard')"
                        class="flex shrink-0 items-center rounded-[10px] py-2 pr-2"
                    >
                        <ApplicationLogo />
                    </Link>

                    <nav class="hidden items-center gap-1 sm:flex" aria-label="Navigation principale">
                        <Link
                            :href="route('dashboard')"
                            class="inline-flex min-h-[40px] items-center gap-2 rounded-[10px] px-3 text-[13px] font-semibold transition-colors duration-150"
                            :class="
                                route().current('dashboard')
                                    ? 'bg-[var(--surface-2)] text-[var(--ink)]'
                                    : 'text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--ink)]'
                            "
                            :aria-current="route().current('dashboard') ? 'page' : undefined"
                        >
                            <AppIcon name="home" :size="18" :accent="route().current('dashboard')" />
                            Tableau de bord
                        </Link>
                        <Link
                            :href="route('my-responses.index')"
                            class="inline-flex min-h-[40px] items-center gap-2 rounded-[10px] px-3 text-[13px] font-semibold transition-colors duration-150"
                            :class="
                                route().current('my-responses.*')
                                    ? 'bg-[var(--surface-2)] text-[var(--ink)]'
                                    : 'text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--ink)]'
                            "
                            :aria-current="route().current('my-responses.*') ? 'page' : undefined"
                        >
                            <AppIcon name="inbox" :size="18" :accent="route().current('my-responses.*')" />
                            Mes réponses
                        </Link>
                        <Link
                            :href="route('profile.edit')"
                            class="inline-flex min-h-[40px] items-center gap-2 rounded-[10px] px-3 text-[13px] font-semibold transition-colors duration-150"
                            :class="
                                route().current('profile.edit')
                                    ? 'bg-[var(--surface-2)] text-[var(--ink)]'
                                    : 'text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--ink)]'
                            "
                            :aria-current="route().current('profile.edit') ? 'page' : undefined"
                        >
                            <AppIcon name="user" :size="18" :accent="route().current('profile.edit')" />
                            Profil
                        </Link>
                    </nav>
                </div>

                <div class="flex items-center gap-1 sm:gap-2">
                    <button
                        type="button"
                        class="q-tool-btn h-11 w-11"
                        aria-label="Apparence : choisir un thème"
                        aria-haspopup="dialog"
                        @click="themeOpen = true"
                    >
                        <AppIcon name="palette" :size="20" />
                    </button>

                    <div class="hidden items-center gap-2 sm:flex">
                        <Link
                            :href="route('profile.edit')"
                            class="inline-flex min-h-[40px] max-w-[220px] items-center gap-2 rounded-[10px] px-2 text-[13px] font-semibold text-[var(--ink)] transition-colors duration-150 hover:bg-[var(--surface-2)]"
                        >
                            <span
                                class="flex h-8 w-8 flex-none select-none items-center justify-center rounded-full border border-[var(--line-strong)] bg-[var(--surface-2)] text-[12px] font-semibold text-[var(--accent-text)]"
                                aria-hidden="true"
                            >
                                {{ initials($page.props.auth.user.name) }}
                            </span>
                            <span class="truncate">{{ $page.props.auth.user.name }}</span>
                        </Link>
                        <Link :href="route('logout')" method="post" as="button" class="q-btn-secondary">
                            <AppIcon name="logout" :size="18" />
                            Déconnexion
                        </Link>
                    </div>

                    <button
                        type="button"
                        class="q-btn-secondary sm:hidden"
                        aria-label="Menu"
                        aria-controls="mobile-navigation"
                        :aria-expanded="showingNavigationDropdown ? 'true' : 'false'"
                        @click="showingNavigationDropdown = !showingNavigationDropdown"
                    >
                        <AppIcon :name="showingNavigationDropdown ? 'close' : 'menu'" :size="18" />
                        Menu
                    </button>
                </div>
            </div>

            <nav
                v-if="showingNavigationDropdown"
                id="mobile-navigation"
                class="border-t border-[var(--line)] sm:hidden"
                aria-label="Navigation mobile"
            >
                <div class="q-shell flex flex-col gap-1 py-3">
                    <p class="flex items-center gap-2 px-3 pb-1 text-[13px] text-[var(--muted)]">
                        <span
                            class="flex h-7 w-7 flex-none select-none items-center justify-center rounded-full border border-[var(--line-strong)] bg-[var(--surface-2)] text-[11px] font-semibold text-[var(--accent-text)]"
                            aria-hidden="true"
                        >
                            {{ initials($page.props.auth.user.name) }}
                        </span>
                        <span class="truncate">{{ $page.props.auth.user.name }}</span>
                    </p>
                    <Link
                        :href="route('dashboard')"
                        class="flex min-h-[44px] items-center gap-2 rounded-[10px] px-3 text-sm font-semibold"
                        :class="
                            route().current('dashboard')
                                ? 'bg-[var(--surface-2)] text-[var(--ink)]'
                                : 'text-[var(--muted)]'
                        "
                        :aria-current="route().current('dashboard') ? 'page' : undefined"
                    >
                        <AppIcon name="home" :size="18" :accent="route().current('dashboard')" />
                        Tableau de bord
                    </Link>
                    <Link
                        :href="route('my-responses.index')"
                        class="flex min-h-[44px] items-center gap-2 rounded-[10px] px-3 text-sm font-semibold"
                        :class="
                            route().current('my-responses.*')
                                ? 'bg-[var(--surface-2)] text-[var(--ink)]'
                                : 'text-[var(--muted)]'
                        "
                        :aria-current="route().current('my-responses.*') ? 'page' : undefined"
                    >
                        <AppIcon name="inbox" :size="18" :accent="route().current('my-responses.*')" />
                        Mes réponses
                    </Link>
                    <Link
                        :href="route('profile.edit')"
                        class="flex min-h-[44px] items-center gap-2 rounded-[10px] px-3 text-sm font-semibold"
                        :class="
                            route().current('profile.edit')
                                ? 'bg-[var(--surface-2)] text-[var(--ink)]'
                                : 'text-[var(--muted)]'
                        "
                        :aria-current="route().current('profile.edit') ? 'page' : undefined"
                    >
                        <AppIcon name="user" :size="18" :accent="route().current('profile.edit')" />
                        Profil
                    </Link>
                    <button
                        type="button"
                        class="flex min-h-[44px] w-full items-center gap-2 rounded-[10px] px-3 text-left text-sm font-semibold text-[var(--muted)]"
                        @click="
                            showingNavigationDropdown = false;
                            themeOpen = true;
                        "
                    >
                        <AppIcon name="palette" :size="18" />
                        Apparence
                    </button>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="flex min-h-[44px] w-full items-center gap-2 rounded-[10px] px-3 text-left text-sm font-semibold text-[var(--muted)]"
                    >
                        <AppIcon name="logout" :size="18" />
                        Déconnexion
                    </Link>
                </div>
            </nav>
        </header>

        <div v-if="$slots.header" class="q-shell pt-6 sm:pt-8">
            <slot name="header" />
        </div>

        <main class="flex-1">
            <slot />
        </main>

        <ThemeDrawer :open="themeOpen" @close="themeOpen = false" />
    </div>
</template>
