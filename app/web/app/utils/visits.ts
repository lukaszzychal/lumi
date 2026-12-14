// Which visits a screen lists; shared by the home screen and the visits screen.
import type { Visit } from './types'

/** Planned and running visits, soonest first. */
export function upcomingVisits(visits: Visit[]): Visit[] {
  return visits.filter(v => v.state === 'upcoming' || v.state === 'in_progress').sort((a, b) => a.start.localeCompare(b.start))
}

/** Visits that took place or were cancelled, in the API order (newest first). */
export function pastVisits(visits: Visit[]): Visit[] {
  return visits.filter(v => v.state === 'completed' || v.state === 'cancelled')
}
