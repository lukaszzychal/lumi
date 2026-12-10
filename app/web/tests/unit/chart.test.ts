import { describe, expect, it } from 'vitest'
import { bars, peakIndex } from '~/utils/chart'

describe('bar chart geometry', () => {
  it('scales the tallest bar to the full height and keeps the gaps', () => {
    const result = bars([{ label: 'a', value: 5 }, { label: 'b', value: 10 }], 106, 100, 6)

    expect(result[1]).toMatchObject({ x: 56, y: 0, width: 50, height: 100 })
    expect(result[0]).toMatchObject({ x: 0, y: 50, height: 50 })
  })

  it('draws nothing for no data and does not divide by zero for all-zero data', () => {
    expect(bars([], 100, 100)).toEqual([])
    expect(bars([{ label: 'a', value: 0 }], 100, 100)[0]!.height).toBe(0)
  })

  it('finds the first peak', () => {
    expect(peakIndex([1, 4, 4, 2])).toBe(1)
    expect(peakIndex([])).toBe(-1)
  })
})
