<script setup lang="ts">
import type { Visit } from '~/utils/types'

const { data, loading, error, offline, reload } = useResource<{ visits: Visit[] }>('/visits')
const upcoming = computed(() => (data.value?.visits ?? []).filter(v => v.state === 'upcoming' || v.state === 'in_progress').sort((a, b) => a.start.localeCompare(b.start)))
const past = computed(() => (data.value?.visits ?? []).filter(v => v.state === 'completed' || v.state === 'cancelled'))
</script>

<template>
  <div>
    <PageHeading title="Wizyty" lead="Zaplanowane i wcześniejsze wizyty umówione na Twój adres e-mail." />
    <LoadState :loading="loading" :error="error" :offline="offline" @retry="reload" />
    <NuxtLink class="btn btn--block" to="/umow">Umów nową wizytę</NuxtLink>
    <template v-if="data">
      <h2 class="section-title">Zaplanowane</h2>
      <ul v-if="upcoming.length" class="list card">
        <li v-for="v in upcoming" :key="v.id"><VisitCard :visit="v" /></li>
      </ul>
      <p v-else class="card__meta">Brak zaplanowanych wizyt.</p>

      <h2 class="section-title">Wcześniej</h2>
      <ul v-if="past.length" class="list card">
        <li v-for="v in past" :key="v.id">
          <VisitCard :visit="v" />
          <NuxtLink v-if="v.state === 'completed'" class="btn btn--ghost gap-top" :to="{ path: '/umow', query: { usluga: v.service_id, osoba: v.staff_id } }" :aria-label="`Umów ponownie: ${v.service}`">Umów ponownie</NuxtLink>
        </li>
      </ul>
      <p v-else class="card__meta">Tu pojawią się Twoje odbyte wizyty.</p>
    </template>
  </div>
</template>
