<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button :type="type" class="q-btn-secondary disabled:opacity-55">
        <slot />
    </button>
</template>
