<script setup lang="ts">
import type { Account, DemoMail } from '~/utils/types'
import { ApiError } from '~/utils/api-error'

definePageMeta({ layout: 'plain' })

const account = useAccount()
const config = useClientConfig()
const step = ref<'email' | 'code'>('email')
const email = ref('')
const code = ref('')
const sending = ref(false)
const message = ref('')
const error = ref('')
const demoMail = ref<DemoMail | null>(null)
const codeField = ref<HTMLInputElement | null>(null)
const emailField = ref<HTMLInputElement | null>(null)

/** The demo box sits above the form; showing the screen only once the config is known keeps the form from jumping (CLS). */
const ready = ref(false)

onMounted(async () => {
  await loadConfig()
  ready.value = true
  if (await loadAccount()) await navigateTo('/')
})

async function requestCode() {
  error.value = ''
  if (!/^\S+@\S+\.\S+$/.test(email.value.trim())) {
    error.value = 'Podaj adres e-mail, na który umawiasz wizyty.'
    return
  }
  sending.value = true
  try {
    const res = await api<{ message: string, demo_mail?: DemoMail }>('/auth/code', { method: 'POST', body: { email: email.value.trim() } })
    message.value = res.message
    demoMail.value = res.demo_mail ?? null
    sending.value = false // before the switch: the new button must not fade in from the disabled colours
    step.value = 'code'
    await nextTick()
    codeField.value?.focus()
  }
  catch (e) {
    error.value = e instanceof ApiError ? e.message : 'Nie udało się wysłać kodu.'
  }
  finally {
    sending.value = false
  }
}

async function verify() {
  error.value = ''
  if (!/^\d{6}$/.test(code.value.replace(/\s/g, ''))) {
    error.value = 'Kod ma 6 cyfr.'
    return
  }
  sending.value = true
  try {
    const res = await api<{ account: Account }>('/auth/verify', { method: 'POST', body: { email: email.value.trim(), code: code.value } })
    account.value = res.account
    await navigateTo('/')
  }
  catch (e) {
    error.value = e instanceof ApiError ? e.message : 'Nie udało się zalogować.'
  }
  finally {
    sending.value = false
  }
}

async function demo(role: 'client' | 'owner') {
  error.value = ''
  sending.value = true
  try {
    const res = await api<{ account: Account }>('/auth/demo', { method: 'POST', body: { role } })
    account.value = res.account
    await navigateTo(role === 'owner' ? '/statystyki' : '/')
  }
  catch (e) {
    error.value = e instanceof ApiError ? e.message : 'Nie udało się zalogować.'
  }
  finally {
    sending.value = false
  }
}

/** The demo accounts from the plugin seed (DemoData); a click fills the field. */
const demoAddresses = [
  { email: 'klientka@lumi.example', who: 'klientka z wizytami i punktami' },
  { email: 'wlascicielka@lumi.example', who: 'właścicielka, widzi statystyki' },
]

function useAddress(address: string) {
  email.value = address
  error.value = ''
  emailField.value?.focus()
}

function restart() {
  step.value = 'email'
  code.value = ''
  demoMail.value = null
  message.value = ''
  error.value = ''
}
</script>

<template>
  <div>
    <NuxtLink to="/logowanie" class="brand">
      <img class="brand__mark" src="/favicon.svg" alt="" width="28" height="28">
      <span class="brand__name">Studio Lumi</span>
    </NuxtLink>
    <PageHeading title="Twoje wizyty i punkty" lead="Zaloguj się adresem e-mail, którego używasz przy rezerwacji. Bez hasła: wyślemy kod." />

    <div v-if="ready">
      <section v-if="config?.demo && step === 'email'" class="card gap-bottom" aria-labelledby="demo-accounts-title">
        <h2 id="demo-accounts-title">Konta demo</h2>
        <p class="card__meta">To wersja demo: kod pokażemy na ekranie, prawdziwy mail nie wychodzi. Stuknij adres, a wpiszemy go w pole poniżej.</p>
        <ul class="list">
          <li v-for="a in demoAddresses" :key="a.email">
            <button type="button" class="choice" @click="useAddress(a.email)">
              <span class="choice__name">{{ a.email }}</span>
              <span class="card__meta">{{ a.who }}</span>
            </button>
          </li>
        </ul>
      </section>

      <form v-if="step === 'email'" novalidate @submit.prevent="requestCode">
        <label class="field">
          <span class="field__label">E-mail</span>
          <span v-if="config?.demo" id="email-hint" class="field__hint">W demo działają tylko adresy testowe: te powyżej albo dowolny w domenie example.com.</span>
          <input ref="emailField" v-model="email" type="email" name="email" autocomplete="email" inputmode="email" required :aria-invalid="error ? 'true' : undefined" :aria-describedby="config?.demo ? 'email-hint login-error' : 'login-error'">
        </label>
        <p id="login-error" class="field__error" role="alert">{{ error }}</p>
        <button type="submit" class="btn btn--block" :disabled="sending">{{ sending ? 'Wysyłamy…' : 'Wyślij kod' }}</button>
      </form>

      <form v-else novalidate @submit.prevent="verify">
        <p class="notice" role="status">{{ message }}</p>
        <label class="field">
          <span class="field__label">Kod z wiadomości</span>
          <span id="code-hint" class="field__hint">6 cyfr, wysłany na {{ email }}</span>
          <input ref="codeField" v-model="code" class="code-input" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required :aria-invalid="error ? 'true' : undefined" aria-describedby="code-hint code-error">
        </label>
        <p id="code-error" class="field__error" role="alert">{{ error }}</p>
        <button type="submit" class="btn btn--block" :disabled="sending">{{ sending ? 'Sprawdzamy…' : 'Zaloguj się' }}</button>
        <div class="row"><button type="button" class="btn btn--ghost" @click="restart">Zmień adres lub wyślij kod ponownie</button></div>

        <section v-if="demoMail" class="card gap-section" aria-labelledby="mail-title">
          <h2 id="mail-title">Wiadomość, którą właśnie wysłaliśmy</h2>
          <p class="card__meta">W demo maile trafiają do skrzynki testowej salonu, więc pokazujemy ją tutaj.</p>
          <p class="gap-top"><strong>{{ demoMail.subject }}</strong></p>
          <p class="mail-preview">{{ demoMail.text }}</p>
        </section>
      </form>

      <section v-if="config?.demo" class="card gap-section" aria-labelledby="demo-title">
        <h2 id="demo-title">Albo bez kodu</h2>
        <p class="card__meta">Te same konta demo jednym kliknięciem. Zmiany znikają w nocy.</p>
        <div class="row">
          <button type="button" class="btn btn--ghost" :disabled="sending" @click="demo('client')">Wejdź jako klientka (demo)</button>
          <button type="button" class="btn btn--ghost" :disabled="sending" @click="demo('owner')">Wejdź jako właścicielka (demo)</button>
        </div>
      </section>

      <StaffPanelNote />
      <p class="footer-note">
        Studio Lumi to salon fikcyjny, a ta aplikacja jest częścią portfolio. Bez cookies śledzących i analityki; jedno ciasteczko trzyma sesję logowania.
        <a href="https://lumi.lukaszzychal.dev/">Wszystkie etapy projektu Lumi</a>
      </p>
    </div>
  </div>
</template>
