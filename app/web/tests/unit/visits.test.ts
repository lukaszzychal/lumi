import { describe, expect, it } from 'vitest'
import type { Visit } from '~/utils/types'
import { pastVisits, upcomingVisits } from '~/utils/visits'

const visit = (id: number, state: Visit['state'], start: string): Visit => ({
  id, state, start, end: start, service: 's', staff: 'p', price: '', points: 0, can_cancel: false, service_id: 1, staff_id: 1,
})

describe('visits', () => {
  // Arrange: newest first, as the API sends them
  const all = [
    visit(1, 'upcoming', '2026-12-20T10:00:00Z'),
    visit(2, 'upcoming', '2026-12-15T10:00:00Z'),
    visit(3, 'in_progress', '2026-12-11T10:00:00Z'),
    visit(4, 'completed', '2026-12-01T10:00:00Z'),
    visit(5, 'cancelled', '2026-11-20T10:00:00Z'),
  ]

  it('lists planned and running visits soonest first', () => {
    expect(upcomingVisits(all).map(v => v.id)).toEqual([3, 2, 1])
  })

  it('lists past and cancelled visits in the API order', () => {
    expect(pastVisits(all).map(v => v.id)).toEqual([4, 5])
  })

  it('does not change the list it gets', () => {
    upcomingVisits(all)
    expect(all.map(v => v.id)).toEqual([1, 2, 3, 4, 5])
  })
})
