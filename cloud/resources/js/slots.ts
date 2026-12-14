/** Free start times as the server returns them from /wizyty/wolne-terminy. */
export interface FreeSlot {
    time: string;
    stylists: { id: number; name: string }[];
}

export interface SlotDay {
    date: string;
    closed: boolean;
    past: boolean;
    minutes: number;
    slots: FreeSlot[];
}

export interface SlotGroup {
    label: string;
    slots: FreeSlot[];
}

/** Morning, afternoon and evening, so a long list of quarter-hours is quick to scan. */
export function groupByPartOfDay(slots: FreeSlot[]): SlotGroup[] {
    const groups: SlotGroup[] = [
        { label: 'Rano', slots: [] },
        { label: 'Po południu', slots: [] },
        { label: 'Wieczorem', slots: [] },
    ];
    for (const slot of slots) {
        const hour = Number(slot.time.slice(0, 2));
        groups[hour < 12 ? 0 : hour < 16 ? 1 : 2]!.slots.push(slot);
    }

    return groups.filter((g) => g.slots.length > 0);
}

/** The sentence shown when a day has nothing to offer. */
export function emptyDayMessage(day: SlotDay, anyStylist: boolean): string {
    if (day.past) return 'Ten dzień już minął. Wybierz dzisiejszy albo późniejszy.';
    if (day.closed) return 'Salon jest tego dnia zamknięty. Wybierz inny dzień.';

    return anyStylist
        ? 'Tego dnia nie ma już wolnego terminu na tę usługę. Wybierz inny dzień.'
        : 'Ta stylistka nie ma już tego dnia wolnego terminu na tę usługę. Wybierz inny dzień albo „Dowolna stylistka”.';
}
