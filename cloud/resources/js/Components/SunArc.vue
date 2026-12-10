<script setup lang="ts">
/** The "light arc" from A2: a half circle with a dot that moves from left (morning) to right (evening). */
const props = defineProps<{ hour: number }>();
const angle = Math.PI * (1 - Math.min(1, Math.max(0, (props.hour - 8) / 12)));
const cx = 14 + 11 * Math.cos(angle);
const cy = 15 - 11 * Math.sin(angle);
</script>

<template>
    <svg class="arc" width="28" height="18" viewBox="0 0 28 18" aria-hidden="true" focusable="false">
        <path d="M3 15a11 11 0 0 1 22 0" fill="none" stroke="#DAC1B8" stroke-width="1.5" />
        <circle :cx="cx" :cy="cy" r="3" fill="#9E4F2A" />
    </svg>
</template>
