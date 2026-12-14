<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SalonPicker from '@/Components/SalonPicker.vue';
import type { Option } from '@/types';
import Hint from '@/Components/Hint.vue';
import { hints } from '@/hints';

defineOptions({ layout: AppLayout });

interface Item { productId: number; name: string; brand: string; sku: string; unit: string; quantity: number; threshold: number; isLow: boolean; value: string; forSale: boolean }

const props = defineProps<{ salon: Option; salons: Option[]; allSalons: Option[]; items: Item[]; kinds: { value: string; label: string }[]; canRecord: boolean; canManageProducts: boolean; canEditProducts: boolean }>();


const onlyLow = ref(false);
const shown = computed(() => (onlyLow.value ? props.items.filter((i) => i.isLow) : props.items));
const form = useForm({ kind: 'delivery' as string, salon_id: props.salon.id, product_id: props.items[0]?.productId ?? null, quantity: null as number | null, to_salon_id: null as number | null, note: '' });
const otherSalons = computed(() => props.allSalons.filter((s) => s.id !== props.salon.id));
const unit = computed(() => props.items.find((i) => i.productId === form.product_id)?.unit ?? '');

function submit(): void {
    // The salon shown now, even if the picker switched it without remounting the page.
    form.transform((d) => ({ ...d, salon_id: props.salon.id })).post('/magazyn/ruchy', { preserveScroll: true, onSuccess: () => form.reset('quantity', 'note') });
}
</script>

<template>
    <Head :title="`Magazyn: ${salon.name}`" />
    <PageHeader title="Magazyn" :lead="salon.name">
        <SalonPicker :salons="salons" :current="salon.id" path="/magazyn" />
        <Link v-if="canManageProducts" href="/magazyn/produkty" class="btn">{{ canEditProducts ? 'Produkty: dodaj, edytuj, usuń' : 'Progi niskiego stanu' }}</Link>
    </PageHeader>
    <p class="muted" style="margin: -8px 0 16px">
        <template v-if="canEditProducts">Kliknij nazwę produktu, żeby go edytować; nowy produkt dodasz przyciskiem „Produkty”. </template>
        <template v-else-if="canManageProducts">Kliknij nazwę produktu, żeby ustawić jego próg niskiego stanu. </template>
        Magazyn należy do salonu; zamyka się go razem z salonem w <Link v-if="canEditProducts" href="/salony">Salony</Link><template v-else>Salony</template>.
    </p>

    <div class="grid three">
        <section class="card" aria-labelledby="h-stock" style="padding: 0">
            <div class="page-head" style="padding: 16px 16px 0; margin-bottom: 8px">
                <h2 id="h-stock">Stany</h2>
                <label class="check" style="padding-top: 0"><input v-model="onlyLow" type="checkbox" /> Tylko do zamówienia</label>
            </div>
            <div class="table-wrap">
                <table class="stack">
                    <caption class="sr-only">Stany produktów w salonie {{ salon.name }}</caption>
                    <thead><tr><th scope="col">Produkt</th><th scope="col" class="num">Stan</th><th scope="col" class="num">Próg</th><th scope="col" class="num">Wartość</th></tr></thead>
                    <tbody>
                        <tr v-for="i in shown" :key="i.productId">
                            <td data-label="Produkt">
                                <Link v-if="canManageProducts" :href="`/magazyn/produkty?edytuj=${i.productId}`">{{ i.name }}<span class="sr-only">: edytuj</span></Link>
                                <template v-else>{{ i.name }}</template><br />
                                <span class="muted">{{ i.brand }} · {{ i.sku }} · <Link :href="`/magazyn/produkty/${i.productId}`">historia<span class="sr-only">: {{ i.name }}</span></Link></span>
                                <span v-if="i.isLow" class="badge badge-low" style="margin-left: 6px">niski stan</span>
                            </td>
                            <td data-label="Stan" class="num">{{ i.quantity }} {{ i.unit }}</td>
                            <td data-label="Próg" class="num">{{ i.threshold }} {{ i.unit }}</td>
                            <td data-label="Wartość" class="num">{{ i.value }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-if="!shown.length" class="empty" style="margin: 16px">Nic poniżej progu.</p>
        </section>

        <section v-if="canRecord" class="card" aria-labelledby="h-move">
            <h2 id="h-move">Zapisz ruch</h2>
            <p class="muted" style="font-size: 14px">Każdy ruch to nowa linia w historii; stanu nie da się nadpisać, tylko skorygować inwentaryzacją.</p>
            <form class="form-grid" novalidate @submit.prevent="submit">
                <fieldset class="field" style="border: 0; padding: 0; margin: 0">
                    <legend>Rodzaj <Hint :text="hints.stockKinds" about="rodzaje ruchów magazynu" /></legend>
                    <label v-for="k in kinds" :key="k.value" class="check" style="padding-top: 6px; min-height: 36px">
                        <input v-model="form.kind" type="radio" name="kind" :value="k.value" /> {{ k.label }}
                    </label>
                </fieldset>
                <div class="field">
                    <label for="mv-product">Produkt</label>
                    <select id="mv-product" v-model="form.product_id">
                        <option v-for="i in items" :key="i.productId" :value="i.productId" :disabled="form.kind === 'sale' && !i.forSale">{{ i.name }}</option>
                    </select>
                    <p v-if="form.errors.product_id" class="error">{{ form.errors.product_id }}</p>
                </div>
                <div v-if="form.kind === 'transfer'" class="field">
                    <label for="mv-to">Do salonu</label>
                    <select id="mv-to" v-model="form.to_salon_id" :aria-invalid="form.errors.to_salon_id ? 'true' : undefined">
                        <option :value="null" disabled>Wybierz</option>
                        <option v-for="s in otherSalons" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                    <p v-if="form.errors.to_salon_id" class="error">{{ form.errors.to_salon_id }}</p>
                </div>
                <div class="field">
                    <label for="mv-qty">{{ form.kind === 'count' ? 'Policzony stan' : 'Ilość' }} ({{ unit }})</label>
                    <input id="mv-qty" v-model.number="form.quantity" type="number" min="0" inputmode="numeric" :aria-invalid="form.errors.quantity ? 'true' : undefined" aria-describedby="mv-qty-e" />
                    <p v-if="form.errors.quantity" id="mv-qty-e" class="error" role="alert">{{ form.errors.quantity }}</p>
                </div>
                <div class="field"><label for="mv-note">Notatka (opcjonalnie)</label><input id="mv-note" v-model="form.note" type="text" maxlength="200" /></div>
                <button type="submit" class="btn btn-primary" :disabled="form.processing">Zapisz ruch</button>
            </form>
        </section>
    </div>
</template>
