<script setup lang="ts">
import Hint from '@/Components/Hint.vue';
import { hints } from '@/hints';
import { computed, ref, watch } from 'vue';
import { emptyDayMessage, groupByPartOfDay, type FreeSlot, type SlotDay } from '@/slots';

/**
 * Shows only start times the server reports as free, as a group of radio buttons. The server checks again on
 * submit, because another desk may take the same time in between.
 */
const props = defineProps<{
    query: Record<string, string | number | null | undefined>;
    anyStylist: boolean;
    error?: string;
}>();
const time = defineModel<string | null>({ required: true });

const day = ref<SlotDay | null>(null);
const loading = ref(false);
const failed = ref(false);
let request = 0;

async function load(): Promise<void> {
    const params = new URLSearchParams();
    for (const [key, value] of Object.entries(props.query)) {
        if (value !== null && value !== undefined && value !== '') params.set(key, String(value));
    }
    if (!params.get('data') || (!params.get('usluga') && !params.get('wizyta'))) {
        day.value = null;
        return;
    }
    const mine = ++request;
    loading.value = true;
    failed.value = false;
    try {
        const response = await fetch(`/wizyty/wolne-terminy?${params}`, { headers: { Accept: 'application/json' } });
        if (mine !== request) return;
        if (!response.ok) throw new Error(String(response.status));
        day.value = (await response.json()) as SlotDay;
        if (time.value && !day.value.slots.some((s) => s.time === time.value)) time.value = null;
    } catch {
        if (mine === request) failed.value = true;
    } finally {
        if (mine === request) loading.value = false;
    }
}

watch(() => JSON.stringify(props.query), load, { immediate: true });

const groups = computed(() => groupByPartOfDay(day.value?.slots ?? []));
const chosen = computed<FreeSlot | undefined>(() => day.value?.slots.find((s) => s.time === time.value));
</script>

<template>
    <fieldset class="slot-picker" :aria-invalid="error ? 'true' : undefined" :aria-describedby="error ? 'slot-error' : undefined">
        <legend>Godzina <Hint :text="hints.slotPicker" about="skąd są wolne godziny" /></legend>
        <p v-if="loading" class="hint" role="status">Sprawdzam wolne terminy…</p>
        <p v-else-if="failed" class="error" role="alert">Nie udało się pobrać wolnych terminów. Odśwież stronę.</p>
        <template v-else-if="day">
            <p v-if="day.slots.length === 0" class="empty-slots" role="status">{{ emptyDayMessage(day, anyStylist) }}</p>
            <div v-for="g in groups" :key="g.label" class="slot-group">
                <p class="label">{{ g.label }}</p>
                <div class="slots">
                    <label v-for="s in g.slots" :key="s.time" class="slot">
                        <input v-model="time" type="radio" name="slot" :value="s.time" />
                        <span class="num">{{ s.time }}</span>
                    </label>
                </div>
            </div>
            <p v-if="chosen && anyStylist" class="hint">
                <template v-if="chosen.stylists.length > 1">Wolne o {{ chosen.time }}: {{ chosen.stylists.map((x) => x.name).join(', ') }}. </template>Wizytę przyjmie {{ chosen.stylists[0]?.name }}.
            </p>
            <p v-else-if="day.slots.length" class="hint">Pokazujemy tylko wolne godziny; wizyta trwa {{ day.minutes }} min.</p>
        </template>
        <p v-if="error" id="slot-error" class="error" role="alert">{{ error }}</p>
    </fieldset>
</template>
