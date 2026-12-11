import { describe, expect, it } from 'vitest';
import { emptyDayMessage, groupByPartOfDay, type SlotDay } from './slots';

const slot = (time: string) => ({ time, stylists: [{ id: 1, name: 'Ewa' }] });
const day = (over: Partial<SlotDay>): SlotDay => ({ date: '2026-12-15', closed: false, past: false, minutes: 30, slots: [], ...over });

describe('groupByPartOfDay', () => {
    it('splits at noon and 16:00 and drops empty groups', () => {
        const groups = groupByPartOfDay([slot('09:00'), slot('11:45'), slot('12:00'), slot('16:00')]);

        expect(groups.map((g) => [g.label, g.slots.map((s) => s.time)])).toEqual([
            ['Rano', ['09:00', '11:45']],
            ['Po południu', ['12:00']],
            ['Wieczorem', ['16:00']],
        ]);
        expect(groupByPartOfDay([slot('18:30')]).map((g) => g.label)).toEqual(['Wieczorem']);
    });
});

describe('emptyDayMessage', () => {
    it('explains a past day before a closed one', () => {
        expect(emptyDayMessage(day({ past: true, closed: true }), false)).toMatch(/już minął/);
        expect(emptyDayMessage(day({ closed: true }), false)).toMatch(/zamknięty/);
    });

    it('points to "Dowolna stylistka" only when one stylist is chosen', () => {
        expect(emptyDayMessage(day({}), false)).toMatch(/Dowolna stylistka/);
        expect(emptyDayMessage(day({}), true)).not.toMatch(/Dowolna stylistka/);
    });
});
