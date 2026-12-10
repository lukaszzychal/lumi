<script setup lang="ts">
import { reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SalonPicker from '@/Components/SalonPicker.vue';
import type { Option } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    salon: Option;
    salons: Option[];
    offers: { id: number; name: string; category: string; minutes: number; priceZl: number; price: string; active: boolean; canEdit: boolean }[];
}>();

const drafts = reactive(Object.fromEntries(props.offers.map((o) => [o.id, { price_zl: o.priceZl, minutes: o.minutes, active: o.active }])));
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
    <Head title="Usługi i ceny" />
    <PageHeader title="Usługi i ceny" :lead="`${salon.name}: cena i czas obowiązują w tym salonie`">
        <SalonPicker :salons="salons" :current="salon.id" path="/uslugi" />
    </PageHeader>
    <div class="card table-wrap" style="padding: 0">
        <table class="stack">
            <thead><tr><th scope="col">Usługa</th><th scope="col">Cena (zł)</th><th scope="col">Czas (min)</th><th scope="col">Dostępna</th><th scope="col"><span class="sr-only">Akcja</span></th></tr></thead>
            <tbody>
                <tr v-for="o in offers" :key="o.id">
                    <td data-label="Usługa">{{ o.name }}<br /><span class="muted">{{ o.category }}</span></td>
                    <template v-if="o.canEdit && drafts[o.id]">
                        <td data-label="Cena"><label class="sr-only" :for="`p-${o.id}`">Cena: {{ o.name }}</label><input :id="`p-${o.id}`" v-model.number="drafts[o.id]!.price_zl" type="number" min="0" step="5" style="max-width: 110px" /></td>
                        <td data-label="Czas"><label class="sr-only" :for="`m-${o.id}`">Czas: {{ o.name }}</label><input :id="`m-${o.id}`" v-model.number="drafts[o.id]!.minutes" type="number" min="15" step="15" style="max-width: 90px" /></td>
                        <td data-label="Dostępna"><label class="check" style="padding-top: 0"><input v-model="drafts[o.id]!.active" type="checkbox" /><span class="sr-only">Dostępna: {{ o.name }}</span></label></td>
                        <td>
                            <button type="button" class="btn btn-small" @click="save(o.id)">Zapisz</button>
                            <p v-if="errors[o.id]" class="error" role="alert">{{ errors[o.id] }}</p>
                        </td>
                    </template>
                    <template v-else>
                        <td data-label="Cena" class="num">{{ o.price }}</td>
                        <td data-label="Czas" class="num">{{ o.minutes }}</td>
                        <td data-label="Dostępna">{{ o.active ? 'tak' : 'nie' }}</td>
                        <td></td>
                    </template>
                </tr>
            </tbody>
        </table>
    </div>
</template>
