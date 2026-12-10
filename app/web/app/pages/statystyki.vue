<script setup lang="ts">
import type { OwnerStats } from '~/utils/types'
import { hourRange, money, percent, shortDay, visits as visitsText } from '~/utils/format'
import { peakIndex } from '~/utils/chart'

definePageMeta({ owner: true })

const weeks = ref(8)
const path = computed(() => `/owner/stats?weeks=${weeks.value}`)
const state = reactive({ data: null as OwnerStats | null, loading: true, error: '', offline: false })

async function load() {
  state.loading = true
  state.error = ''
  try {
    state.data = await api<OwnerStats>(path.value)
  }
  catch (e) {
    const err = e as { message?: string, offline?: boolean }
    state.error = err.message ?? 'Nie udało się pobrać statystyk.'
    state.offline = Boolean(err.offline)
  }
  finally {
    state.loading = false
  }
}
onMounted(load)
watch(weeks, load)

const weekRows = computed(() => (state.data?.weeks ?? []).map(w => ({ label: shortDay(w.week), value: w.visits })))
const hourRows = computed(() => (state.data?.hours ?? []).map(h => ({ label: String(h.hour), value: h.visits })))
const weekSummary = computed(() => {
  const rows = state.data?.weeks ?? []
  const peak = peakIndex(rows.map(r => r.visits))
  return peak < 0 ? 'Brak danych.' : `Wizyty w kolejnych tygodniach, od ${rows[0]!.visits} do ${rows[rows.length - 1]!.visits}; najwięcej w tygodniu od ${shortDay(rows[peak]!.week)}: ${rows[peak]!.visits}.`
})
const hourSummary = computed(() => {
  const rows = state.data?.hours ?? []
  const peak = peakIndex(rows.map(r => r.visits))
  return peak < 0 ? 'Brak danych.' : `Najwięcej wizyt zaczyna się w godzinach ${hourRange(rows[peak]!.hour)}: ${rows[peak]!.visits}.`
})
</script>

<template>
  <div>
    <PageHeading title="Statystyki salonu" lead="Liczby zbiorcze z rezerwacji, bez danych klientek." />
    <div class="range" role="group" aria-label="Zakres">
      <button v-for="w in [4, 8, 12]" :key="w" type="button" class="btn btn--ghost" :aria-pressed="weeks === w" @click="weeks = w">{{ w }} tygodni</button>
    </div>
    <LoadState :loading="state.loading" :error="state.error" :offline="state.offline" @retry="load" />
    <template v-if="state.data && !state.loading">
      <p class="card__meta gap-bottom">Od {{ shortDay(state.data.from) }} do {{ shortDay(state.data.to) }} (tydzień od poniedziałku, czas warszawski).</p>
      <div class="tiles">
        <div class="tile"><span class="label">Wizyty</span><span class="tile__value">{{ state.data.visits }}</span></div>
        <div class="tile"><span class="label">Przychód (szac.)</span><span class="tile__value">{{ money(state.data.revenue) }}</span></div>
        <div class="tile"><span class="label">Wracające klientki</span><span class="tile__value">{{ percent(state.data.returning_rate) }}</span></div>
        <div class="tile"><span class="label">Odwołania</span><span class="tile__value">{{ percent(state.data.cancellation_rate) }}</span></div>
      </div>
      <p class="card__meta gap-bottom">Przychód liczony z cen „od” odbytych wizyt, bez napiwków i sprzedaży kosmetyków.</p>
      <div class="stats-grid">
        <BarChart title="Wizyty w tygodniach" :summary="weekSummary" :rows="weekRows" column-label="Tydzień od" value-label="Wizyty" />
        <BarChart title="Godziny rozpoczęcia wizyt" :summary="hourSummary" :rows="hourRows" column-label="Godzina" value-label="Wizyty" />
      </div>
      <section class="card" aria-labelledby="top-title">
        <h2 id="top-title">Najczęstsze usługi</h2>
        <ol class="list">
          <li v-for="s in state.data.top_services" :key="s.service" class="visit__line"><span>{{ s.service }}</span><span>{{ visitsText(s.visits) }}</span></li>
        </ol>
      </section>
    </template>
  </div>
</template>
