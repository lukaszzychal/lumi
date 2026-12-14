import { reactive, watch, type WatchSource } from 'vue';

/**
 * Editable copies of server rows, keyed by id. Rebuilt whenever the rows change without a remount
 * (another salon picked, a row added), so the table never points at a draft that does not exist.
 */
export function useDrafts<Row extends { id: number }, Draft>(rows: WatchSource<Row[] | null>, toDraft: (row: Row) => Draft): Record<number, Draft> {
    const drafts = reactive<Record<number, Draft>>({}) as Record<number, Draft>;
    watch(rows, (current) => {
        for (const key of Object.keys(drafts)) delete drafts[Number(key)];
        for (const row of current ?? []) drafts[row.id] = toDraft(row);
    }, { immediate: true });

    return drafts;
}
