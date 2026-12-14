import { describe, expect, it } from 'vitest'
import { dayCaption, dayParts, detailErrors, duration, staffToBook, weekday, weekRange } from '~/utils/booking'
import type { FreeStart } from '~/utils/types'

const start = (local: string, staff = [7]): FreeStart => ({ start: `2026-12-11T${local}:00Z`, local, staff })

describe('booking', () => {
  it('splits free hours into the A2 parts of the day by salon time', () => {
    // Arrange
    const starts = [start('09:00'), start('11:30'), start('12:00'), start('15:30'), start('16:00'), start('18:30')]

    // Act
    const parts = dayParts(starts)

    // Assert
    expect(parts.map(p => [p.label, p.starts.map(s => s.local)])).toEqual([
      ['Rano', ['09:00', '11:30']],
      ['Południe', ['12:00', '15:30']],
      ['Wieczór', ['16:00', '18:30']],
    ])
  })

  it('keeps empty parts so the screen can say there is nothing free', () => {
    const parts = dayParts([start('17:00')])

    expect(parts.map(p => p.starts.length)).toEqual([0, 0, 1])
  })

  it.each([[0, 'brak wolnych'], [1, '1 wolna'], [3, '3 wolne'], [5, '5 wolnych'], [12, '12 wolnych'], [22, '22 wolne']])('day caption for %i free hours', (n, text) => {
    expect(dayCaption(n)).toBe(text)
  })

  it('books the chosen person, or the first free one for "dowolna osoba"', () => {
    expect(staffToBook(start('10:00', [9, 7]), 7)).toBe(7)
    expect(staffToBook(start('10:00', [9, 7]), 'any')).toBe(9)
    expect(staffToBook(start('10:00', []), 'any')).toBeNull()
  })

  it('names days and the week in Polish without the phone time zone shifting them', () => {
    expect(weekday('2026-12-14')).toBe('pon')
    expect(weekRange('2026-12-28', '2027-01-03')).toBe('28 grudnia – 3 stycznia')
    expect(weekRange('2026-12-10', '2026-12-16')).toBe('10–16 grudnia')
  })

  it('shows durations as the salon writes them', () => {
    expect(duration(45)).toBe('45 min')
    expect(duration(120)).toBe('2 godz.')
    expect(duration(150)).toBe('2,5 godz.')
  })

  it('checks the contact details with the A2 rules', () => {
    expect(detailErrors({ name: 'A', phone: '12', consent: false })).toEqual({
      name: 'Podaj imię (2-120 znaków).',
      phone: 'Numer jest za krótki lub zawiera niedozwolone znaki. Wpisz 9 cyfr.',
      consent: 'Zgoda na przetwarzanie danych jest wymagana do umówienia wizyty.',
    })
    expect(detailErrors({ name: 'Anna', phone: '+48 600 100 200', consent: true })).toEqual({})
    expect(detailErrors({ name: 'Anna', phone: '600-100-200 wew', consent: true })).toHaveProperty('phone')
  })
})
