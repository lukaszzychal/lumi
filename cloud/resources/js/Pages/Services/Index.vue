<script setup lang="ts">
import { reactive, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SalonPicker from '@/Components/SalonPicker.vue';
import type { Option } from '@/types';

defineOptions({ layout: AppLayout });

interface Offer { id: number; name: string; category: string; minutes: number; priceZl: number; price: string; active: boolean; canEdit: boolean }
interface CatalogueEntry { id: number; name: string; category: string; archived: boolean }

const props = defineProps<{
    salon: Option;
    salons: Option[];
    offers: Offer[];
    archivedOffers: { id: number; name: string; category: string }[];
    addable: { id: number; name: string; category: string }[];
    categories: string[];
    catalogue: CatalogueEntry[] | null;
    canAdd: boolean;
}>();

type Draft = { price_zl: number; minutes: number; active: boolean };
const drafts = reactive<Record<number, Draft>>({});
const catalogueDrafts = reactive<Record<number, { name: string; category: string }>>({});

// Props change without a remount (another salon, a newly added service): rebuild the editable copies from the server.
watch(() => props.offers, (offers) => {
    for (const key of Object.keys(drafts)) delete drafts[Number(key)];
    for (const o of offers) drafts[o.id] = { price_zl: o.priceZl, minutes: o.minutes, active: o.active };
}, { immediate: true });
watch(() => props.catalogue, (catalogue) => {
    for (const key of Object.keys(catalogueDrafts)) delete catalogueDrafts[Number(key)];
    for (const s of catalogue ?? []) catalogueDrafts[s.id] = { name: s.name, category: s.category };
}, { immediate: true });
const errors = reactive<Record<number, string>>({});

function save(id: number): void {
    delete errors[id];
    router.put(`/uslugi/${id}`, drafts[id] ?? {}, {
        preserveScroll: true,
        onError: (e) => (errors[id] = Object.values(e).join(' ')),
    });
}

const adding = ref(false);
const add = useForm({ salon_id: props.salon.id, service_id: (props.addable[0]?.id ?? null) as number | null, name: '', category: '', price_zl: null as number | null, minutes: 60 });

watch(() => [props.salon.id, props.addable] as const, ([salonId, addable]) => {
    add.defaults({ ...add.data(), salon_id: salonId, service_id: addable[0]?.id ?? null });
    add.salon_id = salonId;
    add.service_id = addable[0]?.id ?? null;
});

function submitAdd(): void {
    add.transform((d) => (d.service_id === null ? d : { ...d, name: null, category: null })).post('/uslugi', {
        preserveScroll: true,
        onSuccess: () => {
            add.reset();
            adding.value = false;
        },
    });
}

const catalogueErrors = reactive<Record<number, string>>({});

function saveCatalogue(entry: CatalogueEntry, archived: boolean): void {
    if (archived && !entry.archived && !window.confirm(`Przenieść „${entry.name}” do archiwum? Nie da się jej już umówić w żadnym salonie; historia wizyt zostaje.`)) return;
    delete catalogueErrors[entry.id];
    router.put(`/uslugi/katalog/${entry.id}`, { ...catalogueDrafts[entry.id], archived }, {
        preserveScroll: true,
        onError: (e) => (catalogueErrors[entry.id] = Object.values(e).join(' ')),
    });
}
</script>

<template>
    <Head title="Usługi i ceny" />
    <PageHeader title="Usługi i ceny" :lead="`${salon.name}: cena i czas obowiązują w tym salonie`">
        <SalonPicker :salons="salons" :current="salon.id" path="/uslugi" />
        <button v-if="canAdd" type="button" class="btn btn-primary" :aria-expanded="adding" aria-controls="new-service" @click="adding = !adding">Dodaj usługę</button>
    </PageHeader>

    <form v-if="adding" id="new-service" class="card form-grid" style="margin-bottom: 16px" novalidate @submit.prevent="submitAdd">
        <h2>Nowa usługa w salonie {{ salon.name }}</h2>
        <div class="field">
            <label for="a-service">Usługa</label>
            <select id="a-service" v-model="add.service_id" :aria-invalid="add.errors.service_id ? 'true' : undefined">
                <option v-for="s in addable" :key="s.id" :value="s.id">{{ s.name }} ({{ s.category }})</option>
                <option :value="null">Nowa usługa, której nie ma w katalogu</option>
            </select>
            <p v-if="add.errors.service_id" class="error">{{ add.errors.service_id }}</p>
        </div>
        <div v-if="add.service_id === null" class="form-grid two">
            <div class="field">
                <label for="a-name">Nazwa</label>
                <input id="a-name" v-model="add.name" type="text" maxlength="80" :aria-invalid="add.errors.name ? 'true' : undefined" />
                <p v-if="add.errors.name" class="error">{{ add.errors.name }}</p>
            </div>
            <div class="field">
                <label for="a-category">Kategoria</label>
                <input id="a-category" v-model="add.category" type="text" maxlength="40" list="categories" :aria-invalid="add.errors.category ? 'true' : undefined" />
                <datalist id="categories"><option v-for="c in categories" :key="c" :value="c" /></datalist>
                <p v-if="add.errors.category" class="error">{{ add.errors.category }}</p>
            </div>
        </div>
        <div class="form-grid two">
            <div class="field">
                <label for="a-price">Cena (zł)</label>
                <input id="a-price" v-model.number="add.price_zl" type="number" min="0" step="5" inputmode="decimal" :aria-invalid="add.errors.price_zl ? 'true' : undefined" />
                <p v-if="add.errors.price_zl" class="error">{{ add.errors.price_zl }}</p>
            </div>
            <div class="field">
                <label for="a-minutes">Czas (min)</label>
                <input id="a-minutes" v-model.number="add.minutes" type="number" min="15" max="480" step="15" :aria-invalid="add.errors.minutes ? 'true' : undefined" />
                <p v-if="add.errors.minutes" class="error">{{ add.errors.minutes }}</p>
            </div>
        </div>
        <div class="toolbar">
            <button type="submit" class="btn btn-primary" :disabled="add.processing">Dodaj do salonu</button>
            <button type="button" class="btn btn-quiet" @click="adding = false">Anuluj</button>
        </div>
    </form>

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
                        <td data-label="Czas"><label class="sr-only" :for="`m-${o.id}`">Czas: {{ o.name }}</label><input :id="`m-${o.id}`" v-model.number="drafts[o.id]!.minutes" type="number" min="15" step="15" style="max-width: 90px" /></td>
                        <td data-label="Można umówić"><label class="check" style="padding-top: 0"><input v-model="drafts[o.id]!.active" type="checkbox" /><span class="sr-only">Można umówić: {{ o.name }}</span></label></td>
                        <td>
                            <button type="button" class="btn btn-small" @click="save(o.id)">Zapisz<span class="sr-only">: {{ o.name }}</span></button>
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
    <p v-if="archivedOffers.length" class="muted" style="margin-top: 12px; font-size: 14px">
        W archiwum (zostają w historii wizyt i raportach): {{ archivedOffers.map((o) => o.name).join(', ') }}.
    </p>

    <section v-if="catalogue" class="card" style="margin-top: 24px" aria-labelledby="h-catalogue">
        <h2 id="h-catalogue">Katalog sieci</h2>
        <p class="muted" style="font-size: 14px">Nazwa i kategoria są wspólne dla wszystkich salonów. Usługa w archiwum znika z umawiania wizyt, ale zostaje w historii i raportach.</p>
        <div class="table-wrap">
            <table class="stack">
                <caption class="sr-only">Katalog usług sieci</caption>
                <thead><tr><th scope="col">Nazwa</th><th scope="col">Kategoria</th><th scope="col">Stan</th><th scope="col"><span class="sr-only">Akcje</span></th></tr></thead>
                <tbody>
                    <tr v-for="s in catalogue" :key="s.id">
                        <td data-label="Nazwa"><label class="sr-only" :for="`cn-${s.id}`">Nazwa: {{ s.name }}</label><input :id="`cn-${s.id}`" v-model="catalogueDrafts[s.id]!.name" type="text" maxlength="80" /></td>
                        <td data-label="Kategoria"><label class="sr-only" :for="`cc-${s.id}`">Kategoria: {{ s.name }}</label><input :id="`cc-${s.id}`" v-model="catalogueDrafts[s.id]!.category" type="text" maxlength="40" list="categories-all" /></td>
                        <td data-label="Stan">{{ s.archived ? 'w archiwum' : 'w ofercie' }}</td>
                        <td>
                            <div class="toolbar">
                                <button type="button" class="btn btn-small" @click="saveCatalogue(s, s.archived)">Zapisz<span class="sr-only">: {{ s.name }}</span></button>
                                <button v-if="!s.archived" type="button" class="btn btn-small btn-danger" @click="saveCatalogue(s, true)">Do archiwum<span class="sr-only">: {{ s.name }}</span></button>
                                <button v-else type="button" class="btn btn-small" @click="saveCatalogue(s, false)">Przywróć<span class="sr-only">: {{ s.name }}</span></button>
                            </div>
                            <p v-if="catalogueErrors[s.id]" class="error" role="alert">{{ catalogueErrors[s.id] }}</p>
                        </td>
                    </tr>
                </tbody>
            </table>
            <datalist id="categories-all"><option v-for="c in categories" :key="c" :value="c" /></datalist>
        </div>
    </section>
</template>
