<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';

defineOptions({ layout: AppLayout });

defineProps<{
    product: { id: number; name: string; brand: string; unit: string };
    movements: { id: number; at: string; salon: string; type: string; change: number; balance: number; who: string | null; note: string | null }[];
}>();
</script>

<template>
    <Head :title="product.name" />
    <PageHeader :title="product.name" :lead="`${product.brand} · historia ruchów (ostatnie 100)`">
        <Link href="/magazyn" class="btn">Wróć do magazynu</Link>
    </PageHeader>
    <div class="card table-wrap" style="padding: 0">
        <table class="stack">
            <caption class="sr-only">Ruchy magazynowe produktu {{ product.name }}</caption>
            <thead><tr><th scope="col">Kiedy</th><th scope="col">Salon</th><th scope="col">Ruch</th><th scope="col" class="num">Zmiana</th><th scope="col" class="num">Stan po</th><th scope="col">Kto</th></tr></thead>
            <tbody>
                <tr v-for="m in movements" :key="m.id">
                    <td data-label="Kiedy" class="num">{{ m.at }}</td>
                    <td data-label="Salon">{{ m.salon }}</td>
                    <td data-label="Ruch">{{ m.type }}<template v-if="m.note"><br /><span class="muted">{{ m.note }}</span></template></td>
                    <td data-label="Zmiana" class="num">{{ m.change > 0 ? '+' : '' }}{{ m.change }} {{ product.unit }}</td>
                    <td data-label="Stan po" class="num">{{ m.balance }} {{ product.unit }}</td>
                    <td data-label="Kto">{{ m.who ?? '–' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
