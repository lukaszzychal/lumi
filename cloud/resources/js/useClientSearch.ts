import { ref, watch, type Ref } from 'vue';

export interface ClientHit {
    id: number;
    name: string;
    phone: string | null;
}

/**
 * Debounced client search for the booking form. A newer query aborts the older request, so a slow answer
 * can never overwrite a fresh one; a failed request ends the "searching" state and says so.
 */
export function useClientSearch(query: Ref<string>, onTyped: () => void, delayMs = 250) {
    const results = ref<ClientHit[]>([]);
    const searching = ref(false);
    const failed = ref(false);
    let skipped: string | null = null;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let inFlight: AbortController | undefined;

    /** The field now shows a picked name: do not search for it. */
    function keep(text: string): void {
        skipped = text;
        results.value = [];
    }

    watch(query, (value) => {
        if (skipped !== null && value === skipped) return;
        skipped = null;
        onTyped();
        clearTimeout(timer);
        inFlight?.abort();
        failed.value = false;
        if (value.trim().length < 2) {
            results.value = [];
            searching.value = false;
            return;
        }
        timer = setTimeout(() => void run(value), delayMs);
    });

    async function run(value: string): Promise<void> {
        const controller = new AbortController();
        inFlight = controller;
        searching.value = true;
        try {
            const response = await fetch(`/klienci/szukaj?q=${encodeURIComponent(value)}`, { headers: { Accept: 'application/json' }, signal: controller.signal });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            results.value = (await response.json()) as ClientHit[];
        } catch (error) {
            if (controller.signal.aborted) return;
            results.value = [];
            failed.value = true;
            console.warn('Client search failed', error);
        } finally {
            if (inFlight === controller) searching.value = false;
        }
    }

    return { results, searching, failed, keep };
}
