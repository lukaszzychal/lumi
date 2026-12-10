<script setup lang="ts">
const waiting = useState<ServiceWorker | null>('sw-waiting', () => null)
function refresh() {
  waiting.value?.postMessage('SKIP_WAITING') // the worker takes over; the plugin reloads the page on controllerchange
}
</script>

<template>
  <div v-if="waiting" class="update-bar" role="status">
    <span>Jest nowa wersja aplikacji.</span>
    <button type="button" class="btn" @click="refresh">Odśwież</button>
  </div>
</template>
