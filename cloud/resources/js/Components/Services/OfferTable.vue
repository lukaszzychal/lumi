<script setup lang="ts">
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { useCalendarRules } from '@/calendarRules';
import { useDrafts } from '@/useDrafts';
import RemoveButton from '@/Components/RemoveButton.vue';
import type { Option } from '@/types';
import type { Offer } from './types';

const props = defineProps<{ salon: Option; offers: Offer[] }>();

const { gridMinutes } = useCalendarRules();
const drafts = useDrafts(() => props.offers, (o) => ({ price_zl: o.priceZl, minutes: o.minutes, active: o.active }));
const errors = reactive<Record<number, string>>({});

function save(id: number): void {
    delete errors[id];
    router.put(`/uslugi/${id}`, drafts[id] ?? {}, {
        preserveScroll: true,
        onError: (e) => (errors[id] = Object.values(e).join(' ')),
    });
}
</script>

<template>
    <div class="card table-wrap" style="padding: 0">
        <table class="stack">
            <caption class="sr-only">Usługi w salonie {{ salon.name }}</caption>
            <thead><tr><th scope="col">Usługa</th><th scope="col">Cena (zł)</th><th scope="col">Czas (min)</th><th scope="col">Można umówić</th><th scope="col"><span class="sr-only">Akcja</span></th></tr></thead>
            <tbody>
                <tr v-if="offers.length === 0"><td colspan="5">Ten salon nie ma jeszcze usług. Dodaj pierwszą.</td></tr>
                <tr v-for="o in offers" :key="o.id">
                    <td data-label="Usługa"><span>{{ o.name }}<br /><span class="muted">{{ o.category }}</span></span></td>
                    <template v-if="o.canEdit && drafts[o.id]">
                        <td data-label="Cena"><label class="sr-only" :for="`p-${o.id}`">Cena: {{ o.name }}</label><input :id="`p-${o.id}`" v-model.number="drafts[o.id]!.price_zl" type="number" min="0" step="5" style="max-width: 110px" /></td>
                        <td data-label="Czas"><label class="sr-only" :for="`m-${o.id}`">Czas: {{ o.name }}</label><input :id="`m-${o.id}`" v-model.number="drafts[o.id]!.minutes" type="number" :min="gridMinutes" :step="gridMinutes" style="max-width: 90px" /></td>
                        <td data-label="Można umówić"><label class="check" style="padding-top: 0"><input v-model="drafts[o.id]!.active" type="checkbox" /><span class="sr-only">Można umówić: {{ o.name }}</span></label></td>
                        <td>
                            <div class="row-actions">
                                <button type="button" class="btn btn-small" @click="save(o.id)">Zapisz<span class="sr-only">: {{ o.name }}</span></button>
                                <RemoveButton v-if="o.removal" :removal="o.removal" :name="o.name" />
                            </div>
                            <p v-if="errors[o.id]" class="error" role="alert">{{ errors[o.id] }}</p>
                        </td>
                    </template>
                    <template v-else>
                        <td data-label="Cena" class="num">{{ o.price }}</td>
                        <td data-label="Czas" class="num">{{ o.minutes }}</td>
                        <td data-label="Można umówić">{{ o.active ? 'tak' : 'nie' }}</td>
                        <td></td>
                    </template>
                </tr>
            </tbody>
        </table>
    </div>
</template>
