<script setup lang="ts">
defineProps<{ id: string; label: string; error?: string; hint?: string }>();
</script>

<template>
    <div class="field">
        <label :for="id">{{ label }}</label>
        <slot :describedby="[hint ? `${id}-hint` : '', error ? `${id}-error` : ''].filter(Boolean).join(' ') || undefined" :invalid="error ? 'true' : undefined" />
        <p v-if="hint" :id="`${id}-hint`" class="hint">{{ hint }}</p>
        <p v-if="error" :id="`${id}-error`" class="error">{{ error }}</p>
    </div>
</template>
