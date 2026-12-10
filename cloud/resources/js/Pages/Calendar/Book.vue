<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { Option } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    salon: Option;
    offers: { id: number; name: string; category: string; minutes: number; price: string }[];
    stylists: Option[];
    defaults: { date: string; time: string; stylist_id: number | null; client_id: number | null };
    client: { id: number; first_name: string; last_name: string } | null;
    gridMinutes: number;
}>();

const form = useForm({
    salon_service_id: props.offers[0]?.id ?? null,
    stylist_id: props.defaults.stylist_id ?? props.stylists[0]?.id ?? null,
    client_id: props.defaults.client_id,
    date: props.defaults.date,
    time: props.defaults.time,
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

const chosen = computed(() => props.offers.find((o) => o.id === form.salon_service_id));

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
                <option v-for="s in stylists" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <p v-if="form.errors.stylist_id" class="error">{{ form.errors.stylist_id }}</p>
        </div>

        <div class="form-grid two">
            <div class="field">
                <label for="date">Dzień</label>
                <input id="date" v-model="form.date" type="date" :aria-invalid="form.errors.date ? 'true' : undefined" />
                <p v-if="form.errors.date" class="error">{{ form.errors.date }}</p>
            </div>
            <div class="field">
                <label for="time">Godzina</label>
                <input id="time" v-model="form.time" type="time" :step="gridMinutes * 60" aria-describedby="time-hint time-error" :aria-invalid="form.errors.time ? 'true' : undefined" />
                <p id="time-hint" class="hint">Co {{ gridMinutes }} minut<template v-if="chosen">, wizyta trwa {{ chosen.minutes }} min</template>.</p>
                <p v-if="form.errors.time" id="time-error" class="error" role="alert">{{ form.errors.time }}</p>
            </div>
        </div>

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
