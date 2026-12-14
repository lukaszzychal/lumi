import { describe, expect, it } from 'vitest';
import { layoutDay } from '@/calendar';
import type { Visit } from '@/types';

function visit(id: number, stylistId: number, start: string, minutes: number, status: Visit['status'] = 'booked'): Visit {
    return { id, stylistId, stylist: null, client: 'K', service: 'S', start, end: '', date: '2026-12-14', minutes, status, statusLabel: '', price: '' };
}

describe('layoutDay', () => {
    it('builds 15-minute rows from opening to closing with hour labels', () => {
        const day = layoutDay(['09:00', '11:00'], [], [], 15);

        expect(day.rows).toBe(8);
        expect(day.slots.filter((s) => s.label).map((s) => s.label)).toEqual(['09:00', '10:00']);
    });

    it('places a visit in its stylist column with a span from its length', () => {
        const day = layoutDay(['09:00', '20:00'], [{ id: 7, name: 'A' }, { id: 9, name: 'B' }], [visit(1, 9, '10:30', 90)], 15);

        expect(day.placed).toEqual([expect.objectContaining({ column: 1, row: 6, span: 6 })]);
    });

    it('leaves cancelled visits and unknown stylists out of the grid', () => {
        const day = layoutDay(['09:00', '20:00'], [{ id: 7, name: 'A' }], [visit(1, 7, '10:00', 60, 'cancelled'), visit(2, 99, '10:00', 60)], 15);

        expect(day.placed).toEqual([]);
    });

    it('clips a visit that would run past closing time', () => {
        const day = layoutDay(['09:00', '10:00'], [{ id: 7, name: 'A' }], [visit(1, 7, '09:30', 120)], 15);

        expect(day.placed[0]?.span).toBe(2);
    });

    it('returns an empty day when the salon is closed', () => {
        expect(layoutDay(null, [], [], 15)).toEqual({ rows: 0, slots: [], placed: [] });
    });
});
