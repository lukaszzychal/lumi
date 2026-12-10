import { describe, expect, it } from 'vitest';
import { addDays, formatDay, formatMoney } from '@/format';

describe('format', () => {
    it('formats grosze like the server (non-breaking spaces)', () => {
        expect(formatMoney(12500)).toBe('125 zł');
        expect(formatMoney(123456)).toBe('1 234,56 zł');
        expect(formatMoney(-905)).toBe('-9,05 zł');
    });

    it('shifts dates across a month and the spring clock change', () => {
        expect(addDays('2026-12-31', 1)).toBe('2027-01-01');
        expect(addDays('2027-03-28', 1)).toBe('2027-03-29');
    });

    it('prints a short Polish day', () => {
        expect(formatDay('2026-12-14')).toBe('pon. 14.12');
    });
});
