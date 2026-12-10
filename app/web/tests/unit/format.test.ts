import { describe, expect, it } from 'vitest'
import { hourRange, longDate, money, percent, plural, points, shortDay, visitDay, visitTime } from '~/utils/format'

describe('format', () => {
  it('shows Warsaw time even when the phone is in another zone', () => {
    // Arrange: the test runs in New York (vitest.config.ts); 09:00 UTC in December is 10:00 in Warsaw.
    const iso = '2026-12-11T09:00:00Z'

    // Act, Assert
    expect(visitTime(iso)).toBe('10:00')
    expect(visitDay(iso)).toBe('piątek, 11 grudnia')
    expect(longDate(iso)).toBe('11 grudnia 2026')
  })

  it('handles the evening that is already the next day in Warsaw', () => {
    expect(visitDay('2026-12-31T23:30:00Z')).toBe('piątek, 1 stycznia')
  })

  it('uses summer time after the change', () => {
    expect(visitTime('2026-07-01T08:00:00Z')).toBe('10:00')
  })

  it.each([
    [1, 'punkt'], [2, 'punkty'], [4, 'punkty'], [5, 'punktów'], [12, 'punktów'], [14, 'punktów'], [22, 'punkty'], [25, 'punktów'], [0, 'punktów'], [112, 'punktów'], [104, 'punkty'],
  ])('Polish plural for %i', (n, word) => {
    expect(plural(n, 'punkt', 'punkty', 'punktów')).toBe(word)
  })

  it('formats points and money with Polish grouping', () => {
    expect(points(1)).toBe('1 punkt')
    expect(points(1200)).toBe('1200 punktów') // Polish style: no separator in four-digit numbers
    expect(points(12000).replace(/\s/g, ' ')).toBe('12 000 punktów')
    expect(money(54500).replace(/\s/g, ' ')).toBe('54 500 zł')
  })

  it('shows rates as whole percent and says when there is no data', () => {
    expect(percent(0.479)).toBe('48%')
    expect(percent(0)).toBe('0%')
    expect(percent(null)).toBe('brak danych')
  })

  it('labels chart days and hours', () => {
    expect(shortDay('2026-12-07')).toBe('7 gru')
    expect(hourRange(9)).toBe('9:00–10:00')
  })
})
