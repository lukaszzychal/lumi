<script setup lang="ts">
// The app is for customers (and the owner's statistics); staff keep the calendar in the A2 WordPress panel.
const config = useClientConfig()
onMounted(loadConfig) // cached after the first screen that asked
</script>

<template>
  <p class="footer-note">
    Pracownicy salonu nie logują się tutaj: kalendarz wizyt prowadzą w osobnym
    <a v-if="config?.staff_panel_url" :href="config.staff_panel_url">panelu salonu</a><template v-else>panelu salonu</template>.
  </p>
</template>
