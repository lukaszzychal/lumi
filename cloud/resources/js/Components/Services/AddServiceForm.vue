<script setup lang="ts">
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useCalendarRules } from '@/calendarRules';
import type { Option } from '@/types';
import type { CatalogueOption } from './types';

const props = defineProps<{ salon: Option; addable: CatalogueOption[]; categories: string[] }>();
const emit = defineEmits<{ close: [] }>();

const { gridMinutes } = useCalendarRules();
const form = useForm({ salon_id: props.salon.id, service_id: (props.addable[0]?.id ?? null) as number | null, name: '', category: '', price_zl: null as number | null, minutes: 60 });

// Another salon picked without a remount: the form follows it.
watch(() => [props.salon.id, props.addable] as const, ([salonId, addable]) => {
    form.salon_id = salonId;
    form.service_id = addable[0]?.id ?? null;
});

function submit(): void {
    form.transform((d) => (d.service_id === null ? d : { ...d, name: null, category: null })).post('/uslugi', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('name', 'category', 'price_zl');
            emit('close');
        },
    });
}
</script>

<template>
    <form id="new-service" class="card form-grid" style="margin-bottom: 16px" novalidate @submit.prevent="submit">
        <h2>Nowa usługa w salonie {{ salon.name }}</h2>
        <div class="field">
            <label for="a-service">Usługa</label>
            <select id="a-service" v-model="form.service_id" :aria-invalid="form.errors.service_id ? 'true' : undefined">
                <option v-for="s in addable" :key="s.id" :value="s.id">{{ s.name }} ({{ s.category }})</option>
                <option :value="null">Nowa usługa, której nie ma w katalogu</option>
            </select>
            <p v-if="form.errors.service_id" class="error">{{ form.errors.service_id }}</p>
        </div>
        <div v-if="form.service_id === null" class="form-grid two">
            <div class="field">
                <label for="a-name">Nazwa</label>
                <input id="a-name" v-model="form.name" type="text" maxlength="80" :aria-invalid="form.errors.name ? 'true' : undefined" />
                <p v-if="form.errors.name" class="error">{{ form.errors.name }}</p>
            </div>
            <div class="field">
                <label for="a-category">Kategoria</label>
                <input id="a-category" v-model="form.category" type="text" maxlength="40" list="categories" :aria-invalid="form.errors.category ? 'true' : undefined" />
                <datalist id="categories"><option v-for="c in categories" :key="c" :value="c" /></datalist>
                <p v-if="form.errors.category" class="error">{{ form.errors.category }}</p>
            </div>
        </div>
        <div class="form-grid two">
            <div class="field">
                <label for="a-price">Cena (zł)</label>
                <input id="a-price" v-model.number="form.price_zl" type="number" min="0" step="5" inputmode="decimal" :aria-invalid="form.errors.price_zl ? 'true' : undefined" />
                <p v-if="form.errors.price_zl" class="error">{{ form.errors.price_zl }}</p>
            </div>
            <div class="field">
                <label for="a-minutes">Czas (min)</label>
                <input id="a-minutes" v-model.number="form.minutes" type="number" :min="gridMinutes" max="480" :step="gridMinutes" :aria-invalid="form.errors.minutes ? 'true' : undefined" />
                <p v-if="form.errors.minutes" class="error">{{ form.errors.minutes }}</p>
            </div>
        </div>
        <div class="toolbar">
            <button type="submit" class="btn btn-primary" :disabled="form.processing">Dodaj do salonu</button>
            <button type="button" class="btn btn-quiet" @click="emit('close')">Anuluj</button>
        </div>
    </form>
</template>
