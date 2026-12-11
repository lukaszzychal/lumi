<script setup lang="ts">
import { formatLongDay } from '@/format';
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SlotPicker from '@/Components/SlotPicker.vue';
import type { Option } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    salon: Option;
    offers: { id: number; name: string; category: string; minutes: number; price: string }[];
    stylists: Option[];
    today: string;
    defaults: { date: string; time: string | null; stylist_id: number | null; client_id: number | null };
    client: { id: number; first_name: string; last_name: string } | null;
    gridMinutes: number;
}>();

const form = useForm({
    salon_service_id: props.offers[0]?.id ?? null,
    // null = "Dowolna stylistka": the server picks whoever is free at the chosen time.
    stylist_id: props.defaults.stylist_id as number | null,
    client_id: props.defaults.client_id,
    date: props.defaults.date,
    time: props.defaults.time as string | null,
    notes: '',
});

const categories = computed(() => [...new Set(props.offers.map((o) => o.category))]);
const query = ref(props.client ? `${props.client.first_name} ${props.client.last_name}` : '');
const results = ref<{ id: number; name: string; phone: string | null }[]>([]);
const searching = ref(false);
// Name of the picked client: typing anything else clears the choice and searches again.
let chosenName = props.client ? `${props.client.first_name} ${props.client.last_name}` : '';
let timer: ReturnType<typeof setTimeout> | undefined;

watch(query, (value) => {
    if (chosenName !== '' && value === chosenName) return;
    chosenName = '';
    form.client_id = null;
    clearTimeout(timer);
    if (value.trim().length < 2) {
        results.value = [];
        return;
    }
    timer = setTimeout(async () => {
        searching.value = true;
        const response = await fetch(`/klienci/szukaj?q=${encodeURIComponent(value)}`, { headers: { Accept: 'application/json' } });
        results.value = response.ok ? await response.json() : [];
        searching.value = false;
    }, 250);
});

function choose(c: { id: number; name: string }): void {
    form.client_id = c.id;
    chosenName = c.name;
    query.value = c.name;
    results.value = [];
}

const slotQuery = computed(() => ({ usluga: form.salon_service_id, data: form.date, stylistka: form.stylist_id }));

function submit(): void {
    form.post('/wizyty');
}
</script>

<template>
    <Head title="Nowa wizyta" />
    <PageHeader title="Nowa wizyta" :lead="salon.name" />
    <form class="card form-grid" style="max-width: 720px" novalidate @submit.prevent="submit">
        <div class="field">
            <label for="client">Klientka lub klient</label>
            <input
                id="client"
                v-model="query"
                type="search"
                autocomplete="off"
                role="combobox"
                aria-autocomplete="list"
                aria-controls="client-results"
                :aria-expanded="results.length > 0"
                aria-describedby="client-hint"
                :aria-invalid="form.errors.client_id ? 'true' : undefined"
            />
            <p id="client-hint" class="hint">Wpisz co najmniej 2 litery imienia, nazwiska lub cyfry telefonu.</p>
            <ul v-if="results.length" id="client-results" role="listbox" class="stack-sm" style="list-style: none; padding: 0; margin: 0">
                <li v-for="c in results" :key="c.id" role="option" :aria-selected="form.client_id === c.id">
                    <button type="button" class="persona" style="min-height: 44px" @click="choose(c)">
                        <strong>{{ c.name }}</strong><span v-if="c.phone">{{ c.phone }}</span>
                    </button>
                </li>
            </ul>
            <p v-else-if="searching" class="hint" role="status">Szukam…</p>
            <p v-if="form.errors.client_id" class="error">{{ form.errors.client_id }}</p>
            <p class="hint">Nowa osoba? <a href="/klienci">Dodaj ją w Klientach</a>.</p>
        </div>

        <div class="field">
            <label for="service">Usługa</label>
            <select id="service" v-model="form.salon_service_id" :aria-invalid="form.errors.salon_service_id ? 'true' : undefined">
                <optgroup v-for="cat in categories" :key="cat" :label="cat">
                    <option v-for="o in offers.filter((x) => x.category === cat)" :key="o.id" :value="o.id">{{ o.name }} · {{ o.minutes }} min · {{ o.price }}</option>
                </optgroup>
            </select>
            <p v-if="form.errors.salon_service_id" class="error">{{ form.errors.salon_service_id }}</p>
        </div>

        <div class="field">
            <label for="stylist">Stylistka</label>
            <select id="stylist" v-model="form.stylist_id" :aria-invalid="form.errors.stylist_id ? 'true' : undefined">
                <option :value="null">Dowolna stylistka</option>
                <option v-for="s in stylists" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <p v-if="form.errors.stylist_id" class="error">{{ form.errors.stylist_id }}</p>
        </div>

        <div class="field">
            <label for="date">Dzień</label>
            <input id="date" v-model="form.date" type="date" :min="today" required :aria-invalid="form.errors.date ? 'true' : undefined" style="max-width: 220px" />
            <p v-if="form.date" class="hint" aria-live="polite">{{ formatLongDay(form.date) }}</p>
            <p v-if="form.errors.date" class="error">{{ form.errors.date }}</p>
        </div>

        <SlotPicker v-model="form.time" :query="slotQuery" :any-stylist="form.stylist_id === null" :error="form.errors.time" />

        <div class="field">
            <label for="notes">Notatka do wizyty (opcjonalnie)</label>
            <textarea id="notes" v-model="form.notes" maxlength="500"></textarea>
        </div>

        <div class="toolbar">
            <button type="submit" class="btn btn-primary" :disabled="form.processing">Zapisz wizytę</button>
            <a :href="`/kalendarz?salon=${salon.id}&data=${form.date}`" class="btn btn-quiet">Anuluj</a>
        </div>
    </form>
</template>
