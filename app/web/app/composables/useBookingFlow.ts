import type { BookingDay, BookingProfile, BookingService, BookingStaff, BookingWeekView, FreeStart, Visit } from '~/utils/types'
import { ApiError } from '~/utils/api-error'
import { type StaffChoice, detailErrors, duration, staffToBook } from '~/utils/booking'
import { api } from './useApi'

export const BOOKING_STEPS = ['usługa', 'osoba', 'termin', 'dane'] as const
/** 1–4 as in BOOKING_STEPS, 5 = booked. */
export type BookingStep = 1 | 2 | 3 | 4 | 5

/**
 * State and transitions of the booking screen (pages/umow.vue): service → person → day and hour → details → done.
 * The API is the plugin's booking routes on the A2 booking core (ADR 0007).
 */
export function useBookingFlow() {
  const step = ref<BookingStep>(1)
  const message = ref('')

  const catalogue = useResource<{ services: BookingService[], profile: BookingProfile }>('/booking/services')
  const service = ref<BookingService | null>(null)
  const people = ref<BookingStaff[]>([])
  const choice = ref<StaffChoice | null>(null)
  const peopleLoading = ref(false)

  const week = ref(0)
  const lastWeek = ref(0) // set by the first answer (BookingWeek::MAX_WEEKS - 1 on the server)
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

  function fail(e: unknown, fallback: string) {
    message.value = e instanceof ApiError ? e.message : fallback
  }

  async function pickService(s: BookingService, preselectStaff?: number) {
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
    const wanted = people.value.find(p => p.id === preselectStaff)
    if (wanted) return pickPerson(wanted.id)
    if (people.value.length === 1) return pickPerson(people.value[0]!.id)
    step.value = 2
  }

  async function pickPerson(c: StaffChoice) {
    choice.value = c
    week.value = 0
    selected.value = null
    step.value = 3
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
    return loadWeek()
  }

  function pickDay(d: BookingDay) {
    if (!d.starts.length) return
    date.value = d.date
    selected.value = null
  }

  function toDetails() {
    if (!selected.value) {
      message.value = 'Wybierz godzinę.'
      return
    }
    message.value = ''
    step.value = 4
  }

  /** @returns false when the form has errors (the page moves the focus to the first one) */
  async function submit(): Promise<boolean> {
    errors.value = detailErrors(form)
    if (Object.keys(errors.value).length) return false
    const start = selected.value
    const staff = start && choice.value !== null ? staffToBook(start, choice.value) : null
    if (!start || !service.value || staff === null) {
      step.value = 3
      return true
    }
    busy.value = true
    message.value = ''
    try {
      const res = await api<{ visit: Visit }>('/booking', { method: 'POST', body: {
        service_id: service.value.id, staff_id: staff, start: start.start,
        name: form.name, phone: form.phone, notes: form.notes, consent: form.consent,
      } })
      booked.value = res.visit
      step.value = 5
    }
    catch (e) {
      if (e instanceof ApiError && e.status === 409) {
        // Someone took the hour meanwhile: back to the hours, details stay in the form.
        message.value = 'Ten termin przed chwilą zajęła inna osoba. Wybierz inny. Twoje dane zostały w formularzu.'
        selected.value = null
        step.value = 3
        await loadWeek(true)
        return true
      }
      if (e instanceof ApiError && Object.keys(e.fields).length) errors.value = e.fields
      fail(e, 'Nie udało się umówić wizyty. Spróbuj ponownie.')
    }
    finally {
      busy.value = false
    }
    return true
  }

  function back() {
    message.value = ''
    if (step.value === 3) step.value = people.value.length > 1 ? 2 : 1
    else if (step.value > 1) step.value = (step.value - 1) as BookingStep
  }

  /** Fills the form from the last booking and honours "Umów ponownie" (service and person ids). */
  function start(preselect: { service?: number, staff?: number }) {
    watch(() => catalogue.data.value, async (data) => {
      if (!data) return
      form.name = form.name || data.profile.name
      form.phone = form.phone || data.profile.phone
      const wanted = data.services.find(s => s.id === preselect.service)
      if (wanted) await pickService(wanted, preselect.staff)
    }, { once: true })
  }

  return {
    step, message, catalogue, service, people, choice, peopleLoading,
    week, lastWeek, days, date, selected, weekLoading,
    form, errors, busy, booked, summary,
    pickService, pickPerson, moveWeek, pickDay, toDetails, submit, back, start,
  }
}
