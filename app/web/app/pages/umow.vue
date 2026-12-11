<script setup lang="ts">
// Booking in the app: service → person → day and hour → details → done. The slot picker follows bookings/DESIGN.md
// (week strip, morning/midday/evening groups, only free hours, a fixed action bar within thumb reach).
import type { BookingDay, BookingProfile, BookingService, BookingStaff, BookingWeekView, FreeStart, Visit } from '~/utils/types'
import { ApiError } from '~/utils/api-error'
import { type StaffChoice, dayCaption, dayName, dayParts, detailErrors, duration, staffToBook, weekday, weekRange } from '~/utils/booking'
import { visitDay, visitTime } from '~/utils/format'

const STEPS = ['usługa', 'osoba', 'termin', 'dane']
const route = useRoute()
const config = useClientConfig()

const step = ref(1)
const heading = ref<HTMLElement | null>(null)
const message = ref('')

const catalogue = useResource<{ services: BookingService[], profile: BookingProfile }>('/booking/services')
const service = ref<BookingService | null>(null)
const people = ref<BookingStaff[]>([])
const choice = ref<StaffChoice | null>(null)
const peopleLoading = ref(false)

const week = ref(0)
const lastWeek = ref(7)
const days = ref<BookingDay[]>([])
const date = ref('')
const selected = ref<FreeStart | null>(null)
const weekLoading = ref(false)

const form = reactive({ name: '', phone: '', notes: '', consent: false })
const errors = ref<Record<string, string>>({})
const busy = ref(false)
const booked = ref<Visit | null>(null)

const personName = computed(() => choice.value === 'any' ? 'dowolna osoba' : people.value.find(p => p.id === choice.value)?.name ?? '')
const summary = computed(() => service.value ? [service.value.name, duration(service.value.duration), service.value.price, personName.value].filter(Boolean).join(' · ') : '')
const day = computed(() => days.value.find(d => d.date === date.value) ?? null)
const parts = computed(() => dayParts(day.value?.starts ?? []))
const weekLabel = computed(() => days.value.length ? weekRange(days.value[0]!.date, days.value[days.value.length - 1]!.date) : '')

async function show(n: number) {
  step.value = n
  await nextTick()
  heading.value?.focus({ preventScroll: false })
}

function fail(e: unknown, fallback: string) {
  message.value = e instanceof ApiError ? e.message : fallback
}

async function pickService(s: BookingService, preselect?: number) {
  service.value = s
  choice.value = null
  message.value = ''
  peopleLoading.value = true
  try {
    people.value = (await api<{ staff: BookingStaff[] }>(`/booking/services/${s.id}/staff`)).staff
  }
  catch (e) {
    fail(e, 'Nie udało się pobrać listy osób.')
    return
  }
  finally {
    peopleLoading.value = false
  }
  const wanted = people.value.find(p => p.id === preselect)
  if (wanted) return pickPerson(wanted.id)
  if (people.value.length === 1) return pickPerson(people.value[0]!.id)
  await show(2)
}

async function pickPerson(c: StaffChoice) {
  choice.value = c
  week.value = 0
  selected.value = null
  await show(3)
  await loadWeek()
}

async function loadWeek(keepMessage = false) {
  if (!service.value || choice.value === null) return
  if (!keepMessage) message.value = ''
  weekLoading.value = true
  try {
    const res = await api<BookingWeekView>(`/booking/week?service=${service.value.id}&staff=${choice.value}&week=${week.value}`)
    days.value = res.days
    lastWeek.value = res.last_week
    const keep = res.days.find(d => d.date === date.value && d.starts.length)
    date.value = (keep ?? res.days.find(d => d.starts.length))?.date ?? res.days[0]?.date ?? ''
  }
  catch (e) {
    days.value = []
    fail(e, 'Nie udało się pobrać wolnych terminów.')
  }
  finally {
    weekLoading.value = false
  }
}

function moveWeek(by: number) {
  week.value += by
  selected.value = null
  loadWeek()
}

function pickDay(d: BookingDay) {
  if (!d.starts.length) return
  date.value = d.date
  selected.value = null
}

async function toDetails() {
  if (!selected.value) {
    message.value = 'Wybierz godzinę.'
    return
  }
  message.value = ''
  await show(4)
}

async function submit() {
  errors.value = detailErrors(form)
  if (Object.keys(errors.value).length) {
    await nextTick()
    document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus()
    return
  }
  const start = selected.value
  const staff = start && choice.value !== null ? staffToBook(start, choice.value) : null
  if (!start || !service.value || staff === null) return show(3)
  busy.value = true
  message.value = ''
  try {
    const res = await api<{ visit: Visit }>('/booking', { method: 'POST', body: {
      service_id: service.value.id, staff_id: staff, start: start.start,
      name: form.name, phone: form.phone, notes: form.notes, consent: form.consent,
    } })
    booked.value = res.visit
    await show(5)
  }
  catch (e) {
    if (e instanceof ApiError && e.status === 409) {
      // Someone took the hour meanwhile: back to the hours, details stay in the form.
      message.value = 'Ten termin przed chwilą zajęła inna osoba. Wybierz inny. Twoje dane zostały w formularzu.'
      selected.value = null
      await show(3)
      await loadWeek(true)
      return
    }
    if (e instanceof ApiError && Object.keys(e.fields).length) errors.value = e.fields
    fail(e, 'Nie udało się umówić wizyty. Spróbuj ponownie.')
  }
  finally {
    busy.value = false
  }
}

function back() {
  message.value = ''
  if (step.value === 3) return show(people.value.length > 1 ? 2 : 1)
  show(step.value - 1)
}

// Start: fill the form from the last booking and honour "Umów ponownie" (?usluga=&osoba=).
watch(() => catalogue.data.value, async (data) => {
  if (!data) return
  form.name = form.name || data.profile.name
  form.phone = form.phone || data.profile.phone
  const wanted = data.services.find(s => s.id === Number(route.query.usluga))
  if (wanted) await pickService(wanted, Number(route.query.osoba) || undefined)
}, { once: true })
</script>

<template>
  <div class="booking">
    <PageHeading title="Umów wizytę" :lead="step < 5 ? `Krok ${step} z ${STEPS.length}: ${STEPS[step - 1]}` : undefined" />
    <p class="sr-only" role="status">{{ weekLoading ? 'Wczytujemy wolne terminy…' : '' }}</p>
    <div v-if="message" class="notice" role="alert">{{ message }}</div>

    <LoadState v-if="step === 1" :loading="catalogue.loading.value" :error="catalogue.error.value" :offline="catalogue.offline.value" @retry="catalogue.reload" />

    <section v-if="step === 1 && catalogue.data.value" aria-labelledby="step-title">
      <h2 id="step-title" ref="heading" tabindex="-1" class="section-title">Wybierz usługę</h2>
      <ul class="list card">
        <li v-for="s in catalogue.data.value.services" :key="s.id">
          <button type="button" class="choice" :disabled="peopleLoading" @click="pickService(s)">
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
          <button type="button" class="choice" @click="pickPerson('any')">
            <span class="choice__name">Dowolna osoba</span>
            <span class="card__meta">Pierwszy wolny termin, bez wyboru</span>
          </button>
        </li>
        <li v-for="p in people" :key="p.id">
          <button type="button" class="choice" @click="pickPerson(p.id)">
            <span class="choice__name">{{ p.name }}</span>
            <span v-if="p.role" class="card__meta">{{ p.role }}</span>
          </button>
        </li>
      </ul>
      <div class="row"><button type="button" class="btn btn--ghost" @click="back">Wróć</button></div>
    </section>

    <section v-if="step === 3" aria-labelledby="step-title">
      <h2 id="step-title" ref="heading" tabindex="-1" class="section-title">Wybierz termin</h2>
      <p class="card__meta gap-bottom">{{ summary }}</p>
      <div class="week-nav">
        <button type="button" class="btn btn--ghost" :disabled="week === 0 || weekLoading" aria-label="Poprzedni tydzień" @click="moveWeek(-1)">‹</button>
        <p class="week-nav__label">{{ weekLabel }}</p>
        <button type="button" class="btn btn--ghost" :disabled="week >= lastWeek || weekLoading" aria-label="Następny tydzień" @click="moveWeek(1)">›</button>
      </div>
      <ul class="days" aria-label="Dni tygodnia">
        <li v-for="d in days" :key="d.date">
          <button type="button" class="day" :aria-pressed="d.date === date" :disabled="!d.starts.length || weekLoading" @click="pickDay(d)">
            <span class="sr-only">{{ dayName(d.date) }}, </span>
            <span class="day__dow" aria-hidden="true">{{ weekday(d.date) }}</span>
            <span class="day__num" aria-hidden="true">{{ Number(d.date.slice(8)) }}</span>
            <span class="day__caption">{{ dayCaption(d.starts.length) }}</span>
          </button>
        </li>
      </ul>
      <div class="hours" :aria-busy="weekLoading">
        <p v-if="!weekLoading && days.length && !days.some(d => d.starts.length)" class="card__meta" role="status">W tym tygodniu nie ma wolnych godzin. Sprawdź następny tydzień.</p>
        <template v-else-if="day">
          <section v-for="p in parts" :key="p.id" :aria-labelledby="`part-${p.id}`" class="hours__part">
            <h3 :id="`part-${p.id}`" class="label">{{ p.label }} · {{ p.starts.length ? dayCaption(p.starts.length) : 'brak wolnych godzin' }}</h3>
            <ul v-if="p.starts.length" class="hours__grid">
              <li v-for="s in p.starts" :key="s.start">
                <button type="button" class="hour" :aria-pressed="selected?.start === s.start" @click="selected = s">{{ s.local }}</button>
              </li>
            </ul>
          </section>
        </template>
      </div>
      <div class="action-bar">
        <p class="action-bar__term">{{ selected ? `${visitDay(selected.start)}, ${selected.local}` : 'Wybierz godzinę' }}</p>
        <div class="action-bar__buttons">
          <button type="button" class="btn btn--ghost" @click="back">Wróć</button>
          <button type="button" class="btn" :aria-disabled="!selected" @click="toDetails">Dalej</button>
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
          <button type="button" class="btn btn--ghost" @click="back">Wróć</button>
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
