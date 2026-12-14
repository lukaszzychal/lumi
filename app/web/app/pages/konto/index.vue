<script setup lang="ts">
import { ApiError } from '~/utils/api-error'

const account = useAccount()
const dialog = ref<HTMLDialogElement | null>(null)
const deleteError = ref('')
const busy = ref(false)

async function remove() {
  busy.value = true
  deleteError.value = ''
  try {
    await api('/account', { method: 'DELETE' })
    dialog.value?.close()
    account.value = null
    await navigateTo('/logowanie')
  }
  catch (e) {
    deleteError.value = e instanceof ApiError ? e.message : 'Nie udało się usunąć konta.'
  }
  finally {
    busy.value = false
  }
}
</script>

<template>
  <div>
    <PageHeading title="Konto" />
    <section class="card" aria-labelledby="who-title">
      <h2 id="who-title">Zalogowano jako</h2>
      <p>{{ account?.email }}</p>
      <p v-if="account?.is_owner" class="card__meta">Konto właścicielki salonu: masz też ekran statystyk.</p>
    </section>

    <ul class="list card">
      <li><NuxtLink to="/konto/powiadomienia">Powiadomienia</NuxtLink><p class="card__meta">Przypomnienie o wizycie na telefon.</p></li>
      <li><a :href="`${API_BASE}/account/export`" download="studio-lumi-moje-dane.json">Pobierz moje dane (JSON)</a><p class="card__meta">Konto, wizyty i punkty w jednym pliku.</p></li>
    </ul>

    <div class="row">
      <button type="button" class="btn btn--ghost" @click="signOut">Wyloguj się</button>
      <button v-if="!account?.is_owner" type="button" class="btn btn--danger" @click="dialog?.showModal()">Usuń konto</button>
    </div>

    <StaffPanelNote />

    <dialog ref="dialog" aria-labelledby="delete-title">
      <h2 id="delete-title">Usunąć konto?</h2>
      <p class="gap-top">Usuniemy punkty, kody nagród i powiadomienia. W historii salonu Twoje wizyty zostaną bez imienia, telefonu i adresu e-mail.</p>
      <p v-if="deleteError" class="field__error" role="alert">{{ deleteError }}</p>
      <div class="row">
        <button type="button" class="btn" :disabled="busy" @click="remove">Tak, usuń konto</button>
        <button type="button" class="btn btn--ghost" @click="dialog?.close()">Anuluj</button>
      </div>
    </dialog>
  </div>
</template>
