<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineOptions({ layout: AppLayout });

const props = defineProps<{ exports: { id: number; period: string; salon: string; status: string; rows: number | null; createdAt: string }[] }>();

const labels: Record<string, string> = { queued: 'W kolejce', ready: 'Gotowy', failed: 'Błąd' };
let timer: ReturnType<typeof setInterval> | undefined;

// While something is still in the queue, refresh the list every few seconds (only this prop).
onMounted(() => {
    timer = setInterval(() => {
        if (props.exports.some((e) => e.status === 'queued')) router.reload({ only: ['exports'] });
    }, 4000);
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <Head title="Eksporty" />
    <PageHeader title="Eksporty" lead="Pliki CSV przygotowane w tle. Gotowy plik pobierzesz tylko ze swojego konta.">
        <Link href="/raporty" class="btn">Wróć do raportów</Link>
    </PageHeader>
    <div v-if="exports.length" class="card table-wrap" style="padding: 0" aria-live="polite">
        <table class="stack">
            <thead><tr><th scope="col">Okres</th><th scope="col">Salon</th><th scope="col">Zlecono</th><th scope="col">Status</th><th scope="col">Plik</th></tr></thead>
            <tbody>
                <tr v-for="e in exports" :key="e.id">
                    <td data-label="Okres">{{ e.period }}</td>
                    <td data-label="Salon">{{ e.salon }}</td>
                    <td data-label="Zlecono" class="num">{{ e.createdAt }}</td>
                    <td data-label="Status"><StatusBadge :status="e.status" :label="labels[e.status] ?? e.status" /></td>
                    <td data-label="Plik">
                        <a v-if="e.status === 'ready'" :href="`/raporty/eksporty/${e.id}/pobierz`">Pobierz CSV ({{ e.rows }} wierszy)</a>
                        <span v-else class="muted">–</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <p v-else class="empty">Nie ma jeszcze eksportów. Zleć eksport na stronie raportów.</p>
</template>
