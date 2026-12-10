<script setup lang="ts">
const online = useOnline()
</script>

<template>
  <p v-if="!online" class="notice notice--muted" role="status">
    Jesteś offline. Aplikacja działa, ale nowe dane pokażą się po powrocie do sieci.
  </p>
</template>
