<script setup lang="ts">
import type { PointsView, Reward } from '~/utils/types'
import { ApiError } from '~/utils/api-error'
import { longDate, points } from '~/utils/format'

const { data, loading, error, offline, reload } = useResource<PointsView>('/points')
const busy = ref('')
const result = ref<{ code: string, reward: string } | null>(null)
const redeemError = ref('')
/** Spending points cannot be undone, so "Wymień" first asks to confirm. */
const confirming = ref('')
const resultBox = ref<HTMLElement | null>(null)
const codes = computed(() => (data.value?.entries ?? []).filter(e => e.type === 'redeem' && e.code))

async function redeem(reward: Reward) {
  busy.value = reward.id
  redeemError.value = ''
  result.value = null
  try {
    const res = await api<PointsView & { code: string, reward: string }>('/points/redeem', { method: 'POST', body: { reward: reward.id } })
    data.value = res
    result.value = { code: res.code, reward: res.reward }
    await nextTick()
    resultBox.value?.focus()
  }
  catch (e) {
    redeemError.value = e instanceof ApiError ? e.message : 'Nie udało się wymienić punktów.'
  }
  finally {
    busy.value = ''
    confirming.value = ''
  }
}
</script>

<template>
  <div>
    <PageHeading title="Punkty" lead="1 punkt za każdy złoty wizyty. Punkty ważne 12 miesięcy od wizyty." />
    <InfoTip label="Jak zbierać i wymieniać punkty?">
      <ul>
        <li>Punkty dopisujemy po odbytej wizycie, według ceny usługi: 1 punkt za 1 zł. Odwołana wizyta nie daje punktów.</li>
        <li>Gdy masz dość punktów, przy nagrodzie pojawia się „Wymień”. Po potwierdzeniu dostajesz kod, który pokazujesz w salonie.</li>
        <li>Każde punkty wygasają 12 miesięcy po wizycie, za którą je dostałaś. Najpierw wydajemy te najstarsze.</li>
      </ul>
    </InfoTip>
    <LoadState :loading="loading" :error="error" :offline="offline" @retry="reload" />
    <template v-if="data">
      <section class="card card--accent" aria-labelledby="balance-title">
        <p id="balance-title" class="label">Masz teraz</p>
        <div class="balance">
          <p class="balance__number">{{ data.balance }}<span class="sr-only"> punktów</span></p>
          <PointsArc :balance="data.balance" :goal="data.next_goal?.cost ?? null" />
        </div>
        <p v-if="data.next_goal">Do nagrody „{{ data.next_goal.name }}” brakuje {{ points(data.next_goal.missing) }}.</p>
        <p v-if="data.next_expiry" class="card__meta">{{ points(data.next_expiry.points) }} wygaśnie {{ longDate(data.next_expiry.at) }}.</p>
      </section>

      <div v-if="result" ref="resultBox" class="notice" tabindex="-1" role="status">
        <p>Wymienione: {{ result.reward }}. Pokaż ten kod w salonie:</p>
        <p class="code-box">{{ result.code }}</p>
      </div>
      <p v-if="redeemError" class="notice" role="alert">{{ redeemError }}</p>

      <h2 class="section-title">Nagrody</h2>
      <ul class="list card">
        <li v-for="reward in data.rewards" :key="reward.id" class="reward">
          <div>
            <h3>{{ reward.name }}</h3>
            <p class="card__meta">{{ reward.note }}</p>
            <p class="reward__cost">{{ points(reward.cost) }}</p>
          </div>
          <div v-if="reward.available && confirming === reward.id" class="reward__confirm">
            <p class="card__meta">Odejmiemy {{ points(reward.cost) }}.</p>
            <button type="button" class="btn" :disabled="busy !== ''" :aria-label="`Potwierdź wymianę: ${reward.name}`" @click="redeem(reward)">
              {{ busy === reward.id ? 'Wymieniamy…' : 'Potwierdź' }}
            </button>
            <button type="button" class="btn btn--ghost" :disabled="busy !== ''" @click="confirming = ''">Anuluj</button>
          </div>
          <button v-else-if="reward.available" type="button" class="btn" :disabled="busy !== ''" :aria-label="`Wymień: ${reward.name}`" @click="confirming = reward.id">
            Wymień
          </button>
          <p v-else class="card__meta">Brakuje {{ points(reward.cost - data.balance) }}</p>
        </li>
      </ul>

      <template v-if="codes.length">
        <h2 class="section-title">Twoje kody nagród</h2>
        <ul class="list card">
          <li v-for="c in codes" :key="c.code ?? c.at">
            <p>{{ c.label }} · {{ longDate(c.at) }}</p>
            <p class="code-box">{{ c.code }}</p>
          </li>
        </ul>
      </template>

      <h2 class="section-title">Historia punktów</h2>
      <ul v-if="data.entries.length" class="list card">
        <li v-for="e in data.entries" :key="e.id" class="visit__line">
          <span>{{ e.label }}<br><small class="card__meta">{{ longDate(e.at) }}</small></span>
          <span class="visit__points">{{ e.type === 'earn' ? '+' : '−' }} {{ e.points }}<small v-if="e.expired" class="card__meta"><br>wygasły</small></span>
        </li>
      </ul>
      <p v-else class="card__meta">Punkty pojawią się po pierwszej odbytej wizycie.</p>
    </template>
  </div>
</template>
