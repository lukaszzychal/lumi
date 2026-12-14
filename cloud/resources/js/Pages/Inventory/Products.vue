<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import CategoryField from '@/Components/CategoryField.vue';
import RemoveButton from '@/Components/RemoveButton.vue';
import Hint from '@/Components/Hint.vue';
import { hints } from '@/hints';
import type { Option, Removal } from '@/types';

defineOptions({ layout: AppLayout });

interface Product {
    id: number; name: string; brand: string; sku: string; category: string; unit: string;
    unitCostZl: number; unitCost: string; retailPriceZl: number | null; retailPrice: string | null;
    archived: boolean; thresholds: Record<number, number>; canEdit: boolean; canSetThresholds: boolean; removal: Removal | null;
}

const props = defineProps<{ products: Product[]; salons: Option[]; categories: string[]; units: string[]; canCreate: boolean }>();

const current = computed(() => props.products.filter((p) => !p.archived));
const archived = computed(() => props.products.filter((p) => p.archived));

// One form for adding, editing and (for managers) thresholds only; editing === null means "new product".
const open = ref(false);
const editing = ref<Product | null>(null);
const onlyThresholds = ref(false);
const blank = () => ({
    name: '', brand: '', sku: '', category: '', unit: 'ml', unit_cost_zl: null as number | null, retail_price_zl: null as number | null,
    thresholds: Object.fromEntries(props.salons.map((s) => [s.id, 0])) as Record<number, number>,
});
const form = useForm(blank());

async function show(product: Product | null, thresholdsOnly = false): Promise<void> {
    editing.value = product;
    onlyThresholds.value = thresholdsOnly;
    form.defaults(product === null ? blank() : {
        name: product.name, brand: product.brand, sku: product.sku, category: product.category, unit: product.unit,
        unit_cost_zl: product.unitCostZl, retail_price_zl: product.retailPriceZl, thresholds: { ...product.thresholds },
    });
    form.reset();
    form.clearErrors();
    open.value = true;
    await nextTick();
    document.getElementById('product-form')?.scrollIntoView({ block: 'start' });
    document.getElementById(thresholdsOnly ? `pr-th-${props.salons[0]?.id}` : 'pr-name')?.focus();
}

function close(): void {
    open.value = false;
    editing.value = null;
}

function submit(): void {
    const options = { preserveScroll: true, onSuccess: close };
    if (editing.value === null) form.post('/magazyn/produkty', options);
    else if (onlyThresholds.value) form.transform((d) => ({ thresholds: d.thresholds })).put(`/magazyn/produkty/${editing.value.id}/progi`, options);
    else form.put(`/magazyn/produkty/${editing.value.id}`, options);
}

// "?edytuj=<id>" from the stock list opens that product's form (thresholds only for a manager).
onMounted(() => {
    const id = Number(new URLSearchParams(window.location.search).get('edytuj'));
    const product = current.value.find((p) => p.id === id);
    if (product?.canEdit) void show(product);
    else if (product?.canSetThresholds) void show(product, true);
});

function restore(p: Product): void {
    router.post(`/magazyn/produkty/${p.id}/przywroc`, {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Produkty" />
    <PageHeader title="Produkty" lead="Katalog produktów całej sieci; stany i ruchy są w magazynie każdego salonu">
        <Link href="/magazyn" class="btn">Magazyn</Link>
        <button v-if="canCreate" type="button" class="btn btn-primary" @click="show(null)">Dodaj produkt</button>
    </PageHeader>

    <p v-if="canCreate" class="muted" style="margin: -8px 0 16px">
        <strong>Usuń</strong> usuwa produkt bez ruchów magazynowych. <strong>Do archiwum</strong> ukrywa produkt z historią:
        znika z list i formularzy, ale jego ruchy i raporty zostają, a z archiwum można go przywrócić.
    </p>

    <form v-if="open" id="product-form" class="card form-grid" style="margin-bottom: 16px" novalidate @submit.prevent="submit">
        <h2>{{ editing === null ? 'Nowy produkt' : onlyThresholds ? `Progi: ${editing.name}` : `Edycja: ${editing.name}` }}</h2>
        <template v-if="!onlyThresholds">
            <p class="muted" style="margin: 0">Pola oznaczone * są wymagane.</p>
            <div class="form-grid two">
                <div class="field"><label for="pr-name">Nazwa<span class="req" aria-hidden="true"> *</span></label><input id="pr-name" aria-required="true" v-model="form.name" type="text" maxlength="120" :aria-invalid="form.errors.name ? 'true' : undefined" /><p v-if="form.errors.name" class="error">{{ form.errors.name }}</p></div>
                <div class="field"><label for="pr-brand">Marka<span class="req" aria-hidden="true"> *</span></label><input id="pr-brand" aria-required="true" v-model="form.brand" type="text" maxlength="60" :aria-invalid="form.errors.brand ? 'true' : undefined" /><p v-if="form.errors.brand" class="error">{{ form.errors.brand }}</p></div>
                <div class="field"><label for="pr-sku">Kod (SKU)<span class="req" aria-hidden="true"> *</span></label><input id="pr-sku" aria-required="true" v-model="form.sku" type="text" maxlength="40" :aria-invalid="form.errors.sku ? 'true' : undefined" /><p v-if="form.errors.sku" class="error">{{ form.errors.sku }}</p></div>
                <CategoryField id="pr-category" v-model="form.category" :categories="categories" :error="form.errors.category" required />
                <div class="field">
                    <label for="pr-unit">Jednostka<span class="req" aria-hidden="true"> *</span></label>
                    <select id="pr-unit" aria-required="true" v-model="form.unit" :aria-invalid="form.errors.unit ? 'true' : undefined"><option v-for="u in units" :key="u" :value="u">{{ u }}</option></select>
                    <p v-if="form.errors.unit" class="error">{{ form.errors.unit }}</p>
                </div>
                <div class="field"><label for="pr-cost">Cena zakupu za {{ form.unit }} (zł)<span class="req" aria-hidden="true"> *</span></label><input id="pr-cost" aria-required="true" v-model.number="form.unit_cost_zl" type="number" min="0" step="0.01" inputmode="decimal" :aria-invalid="form.errors.unit_cost_zl ? 'true' : undefined" /><p v-if="form.errors.unit_cost_zl" class="error">{{ form.errors.unit_cost_zl }}</p></div>
                <div class="field"><label for="pr-retail">Cena sprzedaży (zł, puste = nie na sprzedaż)</label><input id="pr-retail" v-model.number="form.retail_price_zl" type="number" min="0" step="0.01" inputmode="decimal" :aria-invalid="form.errors.retail_price_zl ? 'true' : undefined" /><p v-if="form.errors.retail_price_zl" class="error">{{ form.errors.retail_price_zl }}</p></div>
            </div>
        </template>
        <fieldset class="field" style="border: 0; padding: 0; margin: 0">
            <legend>Próg niskiego stanu ({{ form.unit }})</legend>
            <div class="form-grid two">
                <div v-for="s in salons" :key="s.id" class="field">
                    <label :for="`pr-th-${s.id}`">{{ s.name }}</label>
                    <input :id="`pr-th-${s.id}`" v-model.number="form.thresholds[s.id]" type="number" min="0" inputmode="numeric" />
                </div>
            </div>
            <p v-if="form.errors.thresholds" class="error">{{ form.errors.thresholds }}</p>
        </fieldset>
        <div class="toolbar">
            <button type="submit" class="btn btn-primary" :disabled="form.processing">{{ editing === null ? 'Dodaj produkt' : 'Zapisz' }}</button>
            <button type="button" class="btn btn-quiet" @click="close">Anuluj</button>
        </div>
    </form>

    <div class="card table-wrap" style="padding: 0">
        <table class="stack">
            <caption class="sr-only">Produkty sieci</caption>
            <thead><tr><th scope="col">Produkt</th><th scope="col">Kategoria</th><th scope="col" class="num">Zakup</th><th scope="col" class="num">Sprzedaż</th><th scope="col"><span class="sr-only">Akcje</span></th></tr></thead>
            <tbody>
                <tr v-if="current.length === 0"><td colspan="5">Brak produktów. Dodaj pierwszy.</td></tr>
                <tr v-for="p in current" :key="p.id">
                    <td data-label="Produkt"><span><Link :href="`/magazyn/produkty/${p.id}`">{{ p.name }}</Link><br /><span class="muted">{{ p.brand }} · {{ p.sku }} · {{ p.unit }}</span></span></td>
                    <td data-label="Kategoria">{{ p.category }}</td>
                    <td data-label="Zakup" class="num">{{ p.unitCost }} / {{ p.unit }}</td>
                    <td data-label="Sprzedaż" class="num">{{ p.retailPrice ?? '—' }}</td>
                    <td>
                        <div class="row-actions">
                            <button v-if="p.canEdit" type="button" class="btn btn-small" @click="show(p)">Edytuj<span class="sr-only">: {{ p.name }}</span></button>
                            <button v-else-if="p.canSetThresholds" type="button" class="btn btn-small" @click="show(p, true)">Progi<span class="sr-only">: {{ p.name }}</span></button>
                            <RemoveButton v-if="p.removal" :removal="p.removal" :name="p.name" />
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <section v-if="archived.length" class="card" style="margin-top: 16px" aria-labelledby="h-archived">
        <h2 id="h-archived">W archiwum</h2>
        <p class="muted" style="font-size: 14px">Nie ma ich w magazynie ani w formularzach; historia ruchów zostaje.</p>
        <ul class="stack-sm" style="list-style: none; padding: 0">
            <li v-for="p in archived" :key="p.id" class="row-actions" style="align-items: center">
                <span>{{ p.name }} <span class="muted">({{ p.sku }})</span></span>
                <button v-if="p.canEdit" type="button" class="btn btn-small" @click="restore(p)">Przywróć<span class="sr-only">: {{ p.name }}</span></button>
                <Hint v-if="p.canEdit" :text="hints.restoreProduct" :about="`Przywróć: ${p.name}`" />
            </li>
        </ul>
    </section>
</template>
