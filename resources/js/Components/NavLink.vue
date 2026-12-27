<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
    },
});

const classes = computed(() =>
    props.active
        ? 'inline-flex min-h-[40px] items-center gap-2 rounded-[10px] bg-[var(--surface-2)] px-3 text-[13px] font-semibold text-[var(--ink)]'
        : 'inline-flex min-h-[40px] items-center gap-2 rounded-[10px] px-3 text-[13px] font-semibold text-[var(--muted)] transition-colors duration-150 hover:bg-[var(--surface-2)] hover:text-[var(--ink)]',
);
</script>

<template>
    <Link :href="href" :class="classes" :aria-current="active ? 'page' : undefined">
        <slot />
    </Link>
</template>
