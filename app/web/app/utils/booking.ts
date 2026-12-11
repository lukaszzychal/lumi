// Rules of the booking screen, taken from the A2 wizard (bookings/plugins/lumi-booking/blocks/booking/view.js)
// so both places look and check the same.
import type { FreeStart } from './types'
import { plural } from './format'

export type StaffChoice = number | 'any'

const PARTS = [
  { id: 'rano', label: 'Rano', from: 0, to: 12 },
  { id: 'poludnie', label: 'Południe', from: 12, to: 16 },
  { id: 'wieczor', label: 'Wieczór', from: 16, to: 24 },
]

/** Morning, midday and evening by the salon's local hour; empty parts stay, the screen says "brak wolnych godzin". */
export function dayParts(starts: FreeStart[]) {
  return PARTS.map(p => ({ ...p, starts: starts.filter((s) => {
    const hour = Number(s.local.slice(0, 2))
    return hour >= p.from && hour < p.to
  }) }))
}

/** "1 wolna", "3 wolne", "5 wolnych", "brak wolnych" */
export function dayCaption(n: number): string {
  return n === 0 ? 'brak wolnych' : `${n} ${plural(n, 'wolna', 'wolne', 'wolnych')}`
}

/** The person to book: the chosen one, or for "dowolna osoba" the first free at that hour (as in A2). */
export function staffToBook(start: FreeStart, choice: StaffChoice): number | null {
  if (choice !== 'any') return choice
  return start.staff[0] ?? null
}

// Dates are calendar days (Y-m-d): format them at noon UTC so no time zone moves them to another day.
const civil = (date: string) => new Date(`${date}T12:00:00Z`)
const dowFormat = new Intl.DateTimeFormat('pl-PL', { timeZone: 'UTC', weekday: 'short' })
const dayMonth = new Intl.DateTimeFormat('pl-PL', { timeZone: 'UTC', day: 'numeric', month: 'long' })
const fullDay = new Intl.DateTimeFormat('pl-PL', { timeZone: 'UTC', weekday: 'long', day: 'numeric', month: 'long' })

/** "pon" */
export function weekday(date: string): string {
  return dowFormat.format(civil(date)).replace('.', '')
}

/** "poniedziałek, 14 grudnia" */
export function dayName(date: string): string {
  return fullDay.format(civil(date))
}

/** "10–16 grudnia" or "28 grudnia – 3 stycznia" */
export function weekRange(first: string, last: string): string {
  if (first.slice(5, 7) === last.slice(5, 7)) return `${Number(first.slice(8))}–${dayMonth.format(civil(last))}`
  return `${dayMonth.format(civil(first))} – ${dayMonth.format(civil(last))}`
}

/** "45 min", "2 godz.", "2,5 godz." */
export function duration(minutes: number): string {
  return minutes >= 120 && minutes % 30 === 0 ? `${String(minutes / 60).replace('.', ',')} godz.` : `${minutes} min`
}

export interface Details { name: string, phone: string, consent: boolean }

/** Same rules and words as A2 BookingInput; the server checks again. */
export function detailErrors(d: Details): Partial<Record<keyof Details, string>> {
  const errors: Partial<Record<keyof Details, string>> = {}
  const name = d.name.trim()
  if (name.length < 2 || name.length > 120) errors.name = 'Podaj imię (2-120 znaków).'
  const phone = d.phone.trim()
  const digits = phone.replace(/\D+/g, '')
  if (!/^[0-9 +()-]+$/.test(phone) || digits.length < 9 || digits.length > 15) errors.phone = 'Numer jest za krótki lub zawiera niedozwolone znaki. Wpisz 9 cyfr.'
  if (!d.consent) errors.consent = 'Zgoda na przetwarzanie danych jest wymagana do umówienia wizyty.'
  return errors
}
