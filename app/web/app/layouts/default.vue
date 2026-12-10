<script setup lang="ts">
const route = useRoute()
const account = useAccount()
const wide = computed(() => route.path === '/statystyki')
</script>

<template>
  <div>
    <a class="skip-link" href="#tresc">Przejdź do treści</a>
    <header><DemoBanner /></header>
    <main id="tresc" class="app-main" :class="{ 'app-main--wide': wide }" tabindex="-1">
      <OfflineNotice />
      <slot />
    </main>
    <UpdatePrompt />
    <TabBar v-if="account" :owner="account.is_owner" />
  </div>
</template>
