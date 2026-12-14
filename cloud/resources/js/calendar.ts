import type { Option, Visit } from '@/types';
import { toMinutes } from '@/format';

export interface PlacedVisit {
    visit: Visit;
    column: number;
    row: number;
    span: number;
}

export interface DayLayout {
    rows: number;
    slots: { row: number; label: string | null; endsHour: boolean }[];
    placed: PlacedVisit[];
}

/**
 * Places visits on the booking grid (gridMinutes, shared by the server): one column per stylist, rows from opening time.
 * Cancelled visits are left out of the grid (they free the chair) but stay in the list view.
 */
export function layoutDay(hours: [string, string] | null, stylists: Option[], visits: Visit[], grid: number): DayLayout {
    if (!hours) return { rows: 0, slots: [], placed: [] };
    const open = toMinutes(hours[0]);
    const close = toMinutes(hours[1]);
    const rows = Math.max(1, Math.ceil((close - open) / grid));
    const slots = Array.from({ length: rows }, (_, row) => {
        const minute = open + row * grid;
        return {
            row,
            label: minute % 60 === 0 ? `${String(minute / 60).padStart(2, '0')}:00` : null,
            endsHour: (minute + grid) % 60 === 0,
        };
    });
    const columnOf = new Map(stylists.map((s, i) => [s.id, i]));
    const placed = visits
        .filter((v) => v.status !== 'cancelled' && columnOf.has(v.stylistId))
        .map((v) => {
            const row = Math.max(0, Math.floor((toMinutes(v.start) - open) / grid));
            return { visit: v, column: columnOf.get(v.stylistId) ?? 0, row, span: Math.max(1, Math.min(rows - row, Math.ceil(v.minutes / grid))) };
        });

    return { rows, slots, placed };
}
