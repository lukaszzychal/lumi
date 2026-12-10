import { describe, expect, it } from 'vitest'
import { arcPoint, progress } from '~/utils/points'

describe('points arc', () => {
  it('measures progress towards the next reward and clamps it', () => {
    expect(progress(150, 300)).toBe(0.5)
    expect(progress(0, 300)).toBe(0)
    expect(progress(900, 300)).toBe(1)
    expect(progress(-5, 300)).toBe(0)
  })

  it('treats "no goal left" as a full arc', () => {
    expect(progress(1200, null)).toBe(1)
  })

  it('moves the dot from the left end over the top to the right end', () => {
    expect(arcPoint(0)).toEqual({ x: 12, y: 56 })
    expect(arcPoint(0.5)).toEqual({ x: 60, y: 8 })
    expect(arcPoint(1)).toEqual({ x: 108, y: 56 })
  })
})
