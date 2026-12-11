import { describe, expect, it } from 'vitest';
import { nextTick, ref } from 'vue';
import { useDrafts } from './useDrafts';

describe('useDrafts', () => {
    it('rebuilds the drafts when the rows change, dropping rows that are gone', async () => {
        const rows = ref([{ id: 1, price: 10 }]);
        const drafts = useDrafts(rows, (r) => ({ price: r.price }));
        expect(drafts).toEqual({ 1: { price: 10 } });

        rows.value = [{ id: 2, price: 20 }];
        await nextTick();

        expect(drafts).toEqual({ 2: { price: 20 } });
    });
});
