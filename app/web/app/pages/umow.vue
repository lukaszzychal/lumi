<script setup lang="ts">
// Booking in the app: service → person → day and hour → details → done (ADR 0007). State and API calls live in
// useBookingFlow; the page lays the steps out and moves the focus to each step's heading.
import { visitDay, visitTime } from '~/utils/format'

const route = useRoute()
const config = useClientConfig()
const flow = useBookingFlow()
const { step, message, catalogue, people, peopleLoading, days, date, selected, week, lastWeek, weekLoading, form, errors, busy, booked, summary } = flow
const heading = ref<HTMLElement | null>(null)

watch(step, async () => {
  await nextTick()
  heading.value?.focus()
})

async function submit() {
  if (!(await flow.submit())) {
    await nextTick()
    document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus()
  }
}

flow.start({ service: Number(route.query.usluga) || undefined, staff: Number(route.query.osoba) || undefined })
</script>

<template>
  <div class="booking">
    <PageHeading title="Umów wizytę" :lead="step < 5 ? `Krok ${step} z ${BOOKING_STEPS.length}: ${BOOKING_STEPS[step - 1]}` : undefined" />
    <p class="sr-only" role="status">{{ weekLoading ? 'Wczytujemy wolne terminy…' : '' }}</p>
    <div v-if="message" class="notice" role="alert">{{ message }}</div>

    <LoadState v-if="step === 1" :loading="catalogue.loading.value" :error="catalogue.error.value" :offline="catalogue.offline.value" @retry="catalogue.reload" />

    <section v-if="step === 1 && catalogue.data.value" aria-labelledby="step-title">
      <h2 id="step-title" ref="heading" tabindex="-1" class="section-title">Wybierz usługę</h2>
      <ul class="list card">
        <li v-for="s in catalogue.data.value.services" :key="s.id">
          <button type="button" class="choice" :disabled="peopleLoading" @click="flow.pickService(s)">
            <span class="choice__name">{{ s.name }}</span>
            <span class="card__meta">{{ duration(s.duration) }} · {{ s.price }}</span>
          </button>
        </li>
      </ul>
    </section>

    <section v-if="step === 2" aria-labelledby="step-title">
      <h2 id="step-title" ref="heading" tabindex="-1" class="section-title">Kto ma Cię przyjąć?</h2>
      <p class="card__meta gap-bottom">{{ summary }}</p>
      <ul class="list card">
        <li>
          <button type="button" class="choice" @click="flow.pickPerson('any')">
            <span class="choice__name">Dowolna osoba</span>
            <span class="card__meta">Pierwszy wolny termin, bez wyboru</span>
          </button>
        </li>
        <li v-for="p in people" :key="p.id">
          <button type="button" class="choice" @click="flow.pickPerson(p.id)">
            <span class="choice__name">{{ p.name }}</span>
            <span v-if="p.role" class="card__meta">{{ p.role }}</span>
          </button>
        </li>
      </ul>
      <div class="row"><button type="button" class="btn btn--ghost" @click="flow.back">Wróć</button></div>
    </section>

    <section v-if="step === 3" aria-labelledby="step-title">
      <h2 id="step-title" ref="heading" tabindex="-1" class="section-title">Wybierz termin</h2>
      <p class="card__meta gap-bottom">{{ summary }}</p>
      <SlotPicker :days="days" :date="date" :selected="selected" :week="week" :last-week="lastWeek" :loading="weekLoading" @move-week="flow.moveWeek" @pick-day="flow.pickDay" @pick-hour="selected = $event" />
      <div class="action-bar">
        <p class="action-bar__term">{{ selected ? `${visitDay(selected.start)}, ${selected.local}` : 'Wybierz godzinę' }}</p>
        <div class="action-bar__buttons">
          <button type="button" class="btn btn--ghost" @click="flow.back">Wróć</button>
          <button type="button" class="btn" :aria-disabled="!selected" @click="flow.toDetails">Dalej</button>
        </div>
      </div>
    </section>

    <section v-if="step === 4 && selected" aria-labelledby="step-title">
      <h2 id="step-title" ref="heading" tabindex="-1" class="section-title">Sprawdź i potwierdź</h2>
      <div class="card card--accent gap-bottom">
        <p class="visit__when">{{ visitDay(selected.start) }}, {{ selected.local }}</p>
        <p>{{ summary }}</p>
      </div>
      <form novalidate @submit.prevent="submit">
        <label class="field">
          <span class="field__label">Imię</span>
          <input v-model="form.name" name="name" autocomplete="given-name" :aria-invalid="!!errors.name" :aria-describedby="errors.name ? 'name-error' : undefined">
          <span v-if="errors.name" id="name-error" class="field__error">{{ errors.name }}</span>
        </label>
        <label class="field">
          <span class="field__label">Telefon</span>
          <span class="field__hint">Salon zadzwoni tylko, gdy coś się zmieni.</span>
          <input v-model="form.phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" :aria-invalid="!!errors.phone" :aria-describedby="errors.phone ? 'phone-error' : undefined">
          <span v-if="errors.phone" id="phone-error" class="field__error">{{ errors.phone }}</span>
        </label>
        <p class="field"><span class="field__label">E-mail</span>{{ catalogue.data.value?.profile.email }}<span class="field__hint">Potwierdzenie przyjdzie na adres, którym się logujesz.</span></p>
        <label class="field">
          <span class="field__label">Uwagi (nieobowiązkowe)</span>
          <textarea v-model="form.notes" name="notes" rows="3" maxlength="500" />
        </label>
        <label class="switch">
          <input v-model="form.consent" type="checkbox" name="consent" :aria-invalid="!!errors.consent" :aria-describedby="errors.consent ? 'consent-error' : undefined">
          <span>Zgadzam się na przetwarzanie moich danych w celu obsługi wizyty.</span>
        </label>
        <span v-if="errors.consent" id="consent-error" class="field__error">{{ errors.consent }}</span>
        <div class="row">
          <button type="submit" class="btn" :disabled="busy">{{ busy ? 'Umawiamy…' : 'Umów wizytę' }}</button>
          <button type="button" class="btn btn--ghost" @click="flow.back">Wróć</button>
        </div>
      </form>
    </section>

    <section v-if="step === 5 && booked" aria-labelledby="step-title">
      <h2 id="step-title" ref="heading" tabindex="-1" class="section-title">Wizyta umówiona</h2>
      <div class="card card--accent">
        <p class="visit__when">{{ visitDay(booked.start) }}, {{ visitTime(booked.start) }}</p>
        <p>{{ booked.service }} · {{ booked.staff }}</p>
        <div v-if="booked.calendar" class="row">
          <a class="btn btn--ghost" :href="booked.calendar.google" target="_blank" rel="noopener noreferrer">Dodaj do Kalendarza Google</a>
          <a class="btn btn--ghost" :href="booked.calendar.ics">Plik do kalendarza (.ics)</a>
        </div>
      </div>
      <p class="card__meta gap-top">Potwierdzenie wysłaliśmy na {{ catalogue.data.value?.profile.email }}.<template v-if="config?.demo"> W wersji demo poczta trafia do wewnętrznej skrzynki salonu.</template></p>
      <div class="row">
        <NuxtLink class="btn" to="/">Wróć na start</NuxtLink>
        <NuxtLink class="btn btn--ghost" to="/wizyty">Moje wizyty</NuxtLink>
      </div>
    </section>
  </div>
</template>
