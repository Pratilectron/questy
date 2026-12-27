<script setup>
defineProps({
    message: {
        type: String,
    },
});
</script>

<template>
    <div v-show="message" role="alert">
        <p class="text-[13px] font-medium leading-[18px] text-[var(--danger)]">
            {{ message }}
        </p>
    </div>
</template>
