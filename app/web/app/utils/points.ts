// The points arc (DESIGN.md): the dot travels along a half circle as the balance approaches the next reward.

export interface ArcPoint { x: number, y: number }

/** Share of the way to the goal, 0..1. No goal left (everything affordable) means a full arc. */
export function progress(balance: number, goalCost: number | null): number {
  if (goalCost === null || goalCost <= 0) return 1
  return Math.min(1, Math.max(0, balance / goalCost))
}

/** The half circle in the 120 × 64 drawing of PointsArc.vue. */
export const ARC = { cx: 60, cy: 56, r: 48 }

/** SVG path of the half circle, from the left end to the right end. */
export function arcPath({ cx, cy, r } = ARC): string {
  return `M${cx - r} ${cy} A${r} ${r} 0 0 1 ${cx + r} ${cy}`
}

/** Dot position on a half circle of the given radius centred at (cx, cy), from the left end (0) to the right end (1). */
export function arcPoint(share: number, cx = ARC.cx, cy = ARC.cy, r = ARC.r): ArcPoint {
  const angle = Math.PI * (1 - Math.min(1, Math.max(0, share)))
  return { x: round(cx + r * Math.cos(angle)), y: round(cy - r * Math.sin(angle)) }
}

function round(n: number): number {
  return Math.round(n * 100) / 100
}
