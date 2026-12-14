<script setup lang="ts">
defineProps<{ owner: boolean }>()
const route = useRoute()

const tabs = [
  { to: '/', label: 'Start', icon: 'M4 11.5 12 5l8 6.5V20h-5v-5H9v5H4z' },
  { to: '/wizyty', label: 'Wizyty', icon: 'M5 6h14v14H5zM5 10h14M9 4v4M15 4v4' },
  { to: '/punkty', label: 'Punkty', icon: 'M4 17a8 8 0 0 1 16 0M12 9v0M12 17l3-5' },
  { to: '/konto', label: 'Konto', icon: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 20a8 8 0 0 1 16 0' },
]
const ownerTab = { to: '/statystyki', label: 'Statystyki', icon: 'M5 20V10M10 20V4M15 20v-7M20 20V8' }

function current(to: string): boolean {
  return to === '/' ? route.path === '/' : route.path.startsWith(to)
}
</script>

<template>
  <nav class="tabbar" aria-label="Główne">
    <ul>
      <li v-for="tab in owner ? [...tabs, ownerTab] : tabs" :key="tab.to">
        <NuxtLink :to="tab.to" :aria-current="current(tab.to) ? 'page' : undefined">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path :d="tab.icon" /></svg>
          <span>{{ tab.label }}</span>
        </NuxtLink>
      </li>
    </ul>
  </nav>
</template>
