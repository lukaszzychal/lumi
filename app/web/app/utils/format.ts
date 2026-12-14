// Dates and numbers as the salon says them: Polish, Warsaw time, whatever the phone's time zone.
const ZONE = 'Europe/Warsaw' // same as the plugin's SalonTime::ZONE (PHP)

const dayFormat = new Intl.DateTimeFormat('pl-PL', { timeZone: ZONE, weekday: 'long', day: 'numeric', month: 'long' })
const yearFormat = new Intl.DateTimeFormat('pl-PL', { timeZone: ZONE, day: 'numeric', month: 'long', year: 'numeric' })
const timeFormat = new Intl.DateTimeFormat('pl-PL', { timeZone: ZONE, hour: '2-digit', minute: '2-digit' })
const shortDate = new Intl.DateTimeFormat('pl-PL', { timeZone: ZONE, day: 'numeric', month: 'short' })

/** "czwartek, 11 grudnia" */
export function visitDay(iso: string): string {
  return dayFormat.format(new Date(iso))
}

/** "11 grudnia 2026" */
export function longDate(iso: string): string {
  return yearFormat.format(new Date(iso))
}

/** "10:30" */
export function visitTime(iso: string): string {
  return timeFormat.format(new Date(iso))
}

/** "7 gru" for chart axes */
export function shortDay(isoDate: string): string {
  return shortDate.format(new Date(`${isoDate}T12:00:00Z`)).replace('.', '')
}

/** "1 punkt", "3 punkty", "5 punktów", also for 12–14 and 22–24 */
export function points(n: number): string {
  return `${n.toLocaleString('pl-PL')} ${plural(n, 'punkt', 'punkty', 'punktów')}`
}

export function visits(n: number): string {
  return `${n.toLocaleString('pl-PL')} ${plural(n, 'wizyta', 'wizyty', 'wizyt')}`
}

export function plural(n: number, one: string, few: string, many: string): string {
  if (n === 1) return one
  const last = n % 10
  const lastTwo = n % 100
  return last >= 2 && last <= 4 && !(lastTwo >= 12 && lastTwo <= 14) ? few : many
}

/** 54500 -> "54 500 zł" (spaces as the Polish thousands separator, also in tables read aloud) */
export function money(zl: number): string {
  return `${zl.toLocaleString('pl-PL', { useGrouping: true })} zł`
}

/** 0.479 -> "48%" ; null -> "brak danych" */
export function percent(rate: number | null): string {
  return rate === null ? 'brak danych' : `${Math.round(rate * 100)}%`
}

/** "9:00–10:00" for the busiest hours table */
export function hourRange(hour: number): string {
  return `${hour}:00–${hour + 1}:00`
}
