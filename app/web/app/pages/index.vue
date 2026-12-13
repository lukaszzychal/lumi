<script setup lang="ts">
import type { PointsView, Visit } from '~/utils/types'
import { ApiError } from '~/utils/api-error'
import { points, visitDay, visitTime } from '~/utils/format'
import { pastVisits, upcomingVisits } from '~/utils/visits'

const account = useAccount()
const visits = useResource<{ visits: Visit[] }>('/visits')
const pts = useResource<PointsView>('/points')

const next = computed(() => upcomingVisits(visits.data.value?.visits ?? [])[0] ?? null)
const last = computed(() => pastVisits(visits.data.value?.visits ?? []).find(v => v.state === 'completed') ?? null)

const dialog = ref<HTMLDialogElement | null>(null)
const status = ref('')
const cancelError = ref('')
const busy = ref(false)

function askCancel() {
  cancelError.value = ''
  dialog.value?.showModal()
}

async function cancel() {
  if (!next.value) return
  busy.value = true
  try {
    await api(`/visits/${next.value.id}/cancel`, { method: 'POST' })
    dialog.value?.close()
    status.value = 'Wizyta odwołana. Salon dostał informację.'
    await visits.reload()
  }
  catch (e) {
    cancelError.value = e instanceof ApiError ? e.message : 'Nie udało się odwołać wizyty.'
  }
  finally {
    busy.value = false
  }
}
</script>

<template>
  <div>
    <PageHeading title="Dzień dobry" lead="Twoja najbliższa wizyta i punkty w jednym miejscu." />
    <p v-if="account?.is_owner" class="notice">
      To konto właścicielki salonu. Liczby salonu są w zakładce <NuxtLink to="/statystyki">Statystyki</NuxtLink>; poniżej widać aplikację tak, jak widzi ją klientka.
    </p>
    <p class="sr-only" role="status">{{ status }}</p>
    <p v-if="status" class="notice">{{ status }}</p>

    <LoadState :loading="visits.loading.value" :error="visits.error.value" :offline="visits.offline.value" @retry="visits.reload" />
    <template v-if="visits.data.value">
      <section v-if="next" class="card card--accent" aria-labelledby="next-title">
        <p id="next-title" class="label">Najbliższa wizyta</p>
        <p class="visit__when">{{ visitDay(next.start) }}, {{ visitTime(next.start) }}</p>
        <p>{{ next.service }} · {{ next.staff }}</p>
        <div v-if="next.calendar" class="row">
          <a class="btn btn--ghost" :href="next.calendar.google" target="_blank" rel="noopener noreferrer">Dodaj do Kalendarza Google</a>
          <a class="btn btn--ghost" :href="next.calendar.ics">Plik do kalendarza (.ics)</a>
        </div>
        <div class="row">
          <button v-if="next.can_cancel" type="button" class="btn btn--danger" @click="askCancel">Odwołaj wizytę</button>
          <p v-else class="card__meta">Odwołanie na mniej niż 12 godzin przed wizytą: zadzwoń do salonu, +48 000 000 000.</p>
        </div>
      </section>
      <section v-else class="card" aria-labelledby="none-title">
        <h2 id="none-title">Nie masz zaplanowanej wizyty</h2>
        <p class="card__meta">Wybierz usługę i wolną godzinę, potwierdzenie przyjdzie mailem.</p>
      </section>

      <div class="stack">
        <NuxtLink v-if="last" class="btn btn--block" :to="{ path: '/umow', query: { usluga: last.service_id, osoba: last.staff_id } }">Umów ponownie: {{ last.service }}, {{ last.staff }}</NuxtLink>
        <NuxtLink class="btn btn--block" :class="{ 'btn--ghost': last }" to="/umow">Umów nową wizytę</NuxtLink>
      </div>
      <InfoTip v-if="last" label="Czym różnią się te przyciski?">
        <p>„Umów ponownie” zaczyna od tej samej usługi i osoby co ostatnio, zostaje tylko wybór terminu.</p>
        <p>„Umów nową wizytę” zaczyna od wyboru usługi. W obu przypadkach wizyta trafia od razu do kalendarza salonu.</p>
      </InfoTip>
    </template>

    <section class="card gap-section" aria-labelledby="points-title">
      <h2 id="points-title">Punkty</h2>
      <LoadState :loading="pts.loading.value" :error="pts.error.value" :offline="pts.offline.value" @retry="pts.reload" />
      <template v-if="pts.data.value">
        <div class="balance">
          <p class="balance__number">{{ pts.data.value.balance }}</p>
          <PointsArc :balance="pts.data.value.balance" :goal="pts.data.value.next_goal?.cost ?? null" />
        </div>
        <p v-if="pts.data.value.next_goal">Do nagrody „{{ pts.data.value.next_goal.name }}” brakuje {{ points(pts.data.value.next_goal.missing) }}.</p>
        <p v-else>Stać Cię na każdą nagrodę z katalogu.</p>
        <div class="row"><NuxtLink class="btn btn--ghost" to="/punkty">Nagrody i historia punktów</NuxtLink></div>
      </template>
    </section>

    <dialog ref="dialog" aria-labelledby="cancel-title">
      <h2 id="cancel-title">Odwołać wizytę?</h2>
      <p v-if="next" class="gap-top">{{ next.service }}, {{ visitDay(next.start) }}, {{ visitTime(next.start) }}. Termin wróci do kalendarza salonu.</p>
      <p v-if="cancelError" class="field__error" role="alert">{{ cancelError }}</p>
      <div class="row">
        <button type="button" class="btn" :disabled="busy" @click="cancel">Tak, odwołuję</button>
        <button type="button" class="btn btn--ghost" @click="dialog?.close()">Zostawiam wizytę</button>
      </div>
    </dialog>
  </div>
</template>
