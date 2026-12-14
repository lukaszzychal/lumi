// Bar geometry for the owner charts: pure numbers, the SVG only draws them.

export interface Bar { label: string, value: number, x: number, y: number, width: number, height: number }

export function bars(rows: Array<{ label: string, value: number }>, width: number, height: number, gap = 6): Bar[] {
  if (rows.length === 0) return []
  const max = Math.max(1, ...rows.map(r => r.value))
  const barWidth = (width - gap * (rows.length - 1)) / rows.length
  return rows.map((r, i) => {
    const h = Math.round((r.value / max) * height * 100) / 100
    return { label: r.label, value: r.value, x: Math.round(i * (barWidth + gap) * 100) / 100, y: Math.round((height - h) * 100) / 100, width: Math.round(barWidth * 100) / 100, height: h }
  })
}

/** Index of the largest value (first one on ties), or -1 for no data. */
export function peakIndex(values: number[]): number {
  if (values.length === 0) return -1
  return values.reduce((best, v, i) => (v > values[best]! ? i : best), 0)
}
