<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <Link
        :href="href"
        class="flex min-h-[40px] w-full items-center gap-2 px-4 py-2 text-start text-sm leading-5 text-[var(--ink)] transition-colors duration-150 hover:bg-[var(--surface-2)]"
    >
        <slot />
    </Link>
</template>
