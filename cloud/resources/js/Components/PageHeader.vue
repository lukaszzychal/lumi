<script setup lang="ts">
defineProps<{ title: string; lead?: string }>();
</script>

<template>
    <div class="page-head">
        <div>
            <h1>{{ title }}</h1>
            <p v-if="lead">{{ lead }}<slot name="lead-hint" /></p>
        </div>
        <div v-if="$slots.default" class="toolbar"><slot /></div>
    </div>
</template>
