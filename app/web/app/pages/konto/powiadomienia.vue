<script setup lang="ts">
import type { NotificationSettings } from '~/utils/types'
import { ApiError } from '~/utils/api-error'

const { data, loading, error, offline, reload } = useResource<NotificationSettings>('/notifications')
const push = usePush()
const config = useClientConfig()
const status = ref('')
const problem = ref('')
const busy = ref(false)

onMounted(async () => {
  await loadConfig()
  // Best effort: without it the page still works, it only cannot tell whether this device is subscribed.
  await push.inspect().catch((e: unknown) => console.warn('push state unknown', e))
})

async function saveReminders(value: boolean) {
  problem.value = ''
  try {
    data.value = await api<NotificationSettings>('/notifications', { method: 'PUT', body: { reminders: value } })
    status.value = 'Zapisano.'
  }
  catch (e) {
    problem.value = e instanceof ApiError ? e.message : 'Nie udało się zapisać.'
  }
}

async function run(action: () => Promise<void>, done: string) {
  busy.value = true
  problem.value = ''
  status.value = ''
  try {
    await action()
    status.value = done
    await reload()
  }
  catch (e) {
    problem.value = e instanceof Error ? e.message : 'Nie udało się.'
  }
  finally {
    busy.value = false
  }
}

const enable = () => run(() => push.subscribe(config.value?.vapid_public_key ?? ''), 'Powiadomienia włączone na tym urządzeniu.')
const disable = () => run(() => push.unsubscribe(), 'Powiadomienia wyłączone na tym urządzeniu.')
const test = () => run(async () => {
  const res = await api<{ sent: number }>('/notifications/test', { method: 'POST' })
  if (res.sent === 0) throw new Error('Nie udało się dostarczyć powiadomienia. Włącz je ponownie na tym urządzeniu.')
}, 'Wysłane. Powiadomienie powinno pojawić się za chwilę.')
</script>

<template>
  <div>
    <PageHeading title="Powiadomienia" lead="Przypomnimy o wizycie dzień wcześniej, tak jak w mailu." />
    <InfoTip label="Jak działają powiadomienia?">
      <ul>
        <li>„Włącz powiadomienia” pyta przeglądarkę o zgodę na tym jednym urządzeniu. Na każdym telefonie czy komputerze włączasz je osobno.</li>
        <li>„Przypomnienie o wizycie” decyduje, czy w ogóle wysyłamy przypomnienia, na wszystkie Twoje urządzenia.</li>
        <li>Mail z przypomnieniem przychodzi zawsze, niezależnie od tych ustawień.</li>
      </ul>
    </InfoTip>
    <p class="sr-only" role="status">{{ status }}</p>
    <p v-if="status" class="notice">{{ status }}</p>
    <p v-if="problem" class="notice" role="alert">{{ problem }}</p>
    <LoadState :loading="loading" :error="error" :offline="offline" @retry="reload" />

    <template v-if="data">
      <section class="card" aria-labelledby="device-title">
        <h2 id="device-title">To urządzenie</h2>
        <template v-if="push.support.value === 'supported'">
          <p v-if="!data.push_ready" class="card__meta">Salon nie ma jeszcze włączonych powiadomień.</p>
          <template v-else-if="push.subscribed.value">
            <p>Powiadomienia są włączone.</p>
            <div class="row">
              <button type="button" class="btn" :disabled="busy" @click="test">Wyślij powiadomienie testowe</button>
              <button type="button" class="btn btn--ghost" :disabled="busy" @click="disable">Wyłącz na tym urządzeniu</button>
            </div>
          </template>
          <template v-else>
            <p v-if="push.permission.value === 'denied'" class="card__meta">Powiadomienia są zablokowane w ustawieniach przeglądarki dla tej strony.</p>
            <p v-else class="card__meta">Przeglądarka zapyta o zgodę.</p>
            <div class="row"><button type="button" class="btn" :disabled="busy || push.permission.value === 'denied'" @click="enable">Włącz powiadomienia</button></div>
          </template>
        </template>
        <p v-else-if="push.support.value === 'ios-needs-install'">
          Na iPhonie i iPadzie powiadomienia działają tylko w aplikacji dodanej do ekranu początkowego: w Safari stuknij „Udostępnij”, potem „Do ekranu początkowego”, i otwórz Lumi z ikony.
        </p>
        <p v-else>Ta przeglądarka nie obsługuje powiadomień. Przypomnienie dostaniesz mailem.</p>
        <p class="card__meta gap-top">Urządzenia z włączonymi powiadomieniami: {{ data.devices }}.</p>
      </section>

      <section class="card" aria-labelledby="what-title">
        <h2 id="what-title">O czym powiadamiać</h2>
        <label class="switch">
          <input type="checkbox" :checked="data.reminders" @change="saveReminders(($event.target as HTMLInputElement).checked)">
          <span>Przypomnienie o wizycie<small>Dzień przed wizytą, razem z mailem.</small></span>
        </label>
      </section>
      <NuxtLink to="/konto" class="btn btn--ghost">Wróć do konta</NuxtLink>
    </template>
  </div>
</template>
