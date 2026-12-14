<script setup lang="ts">
// Loading, offline and error states of a data screen, with a stable height so nothing jumps.
defineProps<{ loading: boolean, error: string, offline: boolean }>()
defineEmits<{ retry: [] }>()
</script>

<template>
  <div>
    <div v-if="loading" aria-hidden="true"><div class="skeleton" /><div class="skeleton" /></div>
    <p v-if="loading" class="sr-only" role="status">Wczytujemy dane…</p>
    <div v-else-if="error" class="notice" :class="{ 'notice--muted': offline }" role="alert">
      <p>{{ error }}</p>
      <div class="row"><button type="button" class="btn btn--ghost" @click="$emit('retry')">Spróbuj ponownie</button></div>
    </div>
  </div>
</template>
