<script setup>
defineProps({
    type: {
        type: String,
        default: 'submit',
    },
});
</script>

<template>
    <button :type="type" class="q-btn disabled:opacity-55">
        <slot />
    </button>
</template>
