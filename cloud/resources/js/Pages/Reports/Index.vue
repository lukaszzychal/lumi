<script setup lang="ts">
import { computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import BarChart from '@/Components/BarChart.vue';
import type { Option } from '@/types';
import { formatDay, formatMoney } from '@/format';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    filters: { od: string; do: string; salon: number | null };
    salons: Option[];
    kpi: { revenue: string; visits: number; averageTicket: string; noShowRate: number };
    revenueBySalon: { salon: string; revenue_grosz: number; revenue: string; visits: number; no_shows: number }[];
    revenueByDay: { day: string; revenue_grosz: number }[];
    utilisation: { stylist_id: number; stylist: string; salon: string; booked_minutes: number; available_minutes: number; percent: number }[];
    topServices: { service: string; visits: number; revenue: string; revenue_grosz: number }[];
    stock: { salon: string; value: string; usage: string; low_items: number }[];
}>();

const filters = useForm({ od: props.filters.od, do: props.filters.do, salon: props.filters.salon ?? ('' as number | '') });
const dayRows = computed(() => props.revenueByDay.map((r) => ({ label: formatDay(r.day), value: r.revenue_grosz, display: formatMoney(r.revenue_grosz) })));
const serviceRows = computed(() => props.topServices.map((r) => ({ label: r.service, value: r.revenue_grosz, display: r.revenue })));

function apply(): void {
    const query: Record<string, string> = { od: filters.od, do: filters.do };
    if (filters.salon !== '') query.salon = String(filters.salon);
    router.get('/raporty', query, { preserveScroll: true });
}

function exportCsv(): void {
    router.post('/raporty/eksporty', { od: filters.od, do: filters.do, salon: filters.salon === '' ? null : filters.salon });
}
</script>

<template>
    <Head title="Raporty" />
    <PageHeader title="Raporty" :lead="`${formatDay(filters.od)} – ${formatDay(filters.do)}`">
        <button type="button" class="btn" @click="exportCsv">Eksport wizyt do CSV</button>
    </PageHeader>

    <form class="card toolbar" style="margin-bottom: 16px; align-items: flex-end" @submit.prevent="apply">
        <div class="field"><label for="r-from">Od</label><input id="r-from" v-model="filters.od" type="date" /></div>
        <div class="field"><label for="r-to">Do</label><input id="r-to" v-model="filters.do" type="date" /></div>
        <div v-if="salons.length > 1" class="field">
            <label for="r-salon">Salon</label>
            <select id="r-salon" v-model="filters.salon">
                <option value="">Wszystkie salony</option>
                <option v-for="s in salons" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Pokaż</button>
    </form>

    <section aria-label="Podsumowanie okresu" class="kpis">
        <div class="kpi"><span class="label">Przychód z usług</span><span class="value num">{{ kpi.revenue }}</span></div>
        <div class="kpi"><span class="label">Wizyty zakończone</span><span class="value num">{{ kpi.visits }}</span></div>
        <div class="kpi"><span class="label">Średni paragon</span><span class="value num">{{ kpi.averageTicket }}</span></div>
        <div class="kpi"><span class="label">Nieobecności</span><span class="value num">{{ kpi.noShowRate }}%</span></div>
    </section>

    <div class="grid two">
        <section class="card" aria-labelledby="h-day">
            <h2 id="h-day">Przychód dzień po dniu</h2>
            <BarChart title="Zakończone wizyty, suma cen" :rows="dayRows" value-label="Przychód" orientation="vertical" />
        </section>
        <section class="card" aria-labelledby="h-top">
            <h2 id="h-top">Najczęstsze usługi</h2>
            <BarChart title="Usługi według przychodu" :rows="serviceRows" value-label="Przychód" />
        </section>
    </div>

    <section class="card" aria-labelledby="h-salons">
        <h2 id="h-salons">Salony</h2>
        <div class="table-wrap">
            <table class="stack">
                <thead><tr><th scope="col">Salon</th><th scope="col" class="num">Przychód</th><th scope="col" class="num">Wizyty</th><th scope="col" class="num">Nieobecności</th></tr></thead>
                <tbody>
                    <tr v-for="r in revenueBySalon" :key="r.salon">
                        <td data-label="Salon">{{ r.salon }}</td>
                        <td data-label="Przychód" class="num">{{ r.revenue }}</td>
                        <td data-label="Wizyty" class="num">{{ r.visits }}</td>
                        <td data-label="Nieobecności" class="num">{{ r.no_shows }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card" aria-labelledby="h-util">
        <h2 id="h-util">Obłożenie stylistek</h2>
        <p class="muted" style="font-size: 14px">Czas wizyt (także nieobecności) wobec godzin otwarcia salonu w okresie.</p>
        <div class="table-wrap">
            <table class="stack">
                <thead><tr><th scope="col">Stylistka</th><th scope="col">Salon</th><th scope="col" class="num">Godziny wizyt</th><th scope="col">Obłożenie</th></tr></thead>
                <tbody>
                    <tr v-for="u in utilisation" :key="u.stylist_id">
                        <td data-label="Stylistka">{{ u.stylist }}</td>
                        <td data-label="Salon">{{ u.salon }}</td>
                        <td data-label="Godziny wizyt" class="num">{{ Math.round(u.booked_minutes / 60) }} h</td>
                        <td data-label="Obłożenie">
                            <span style="display: flex; gap: 8px; align-items: center; justify-content: flex-end">
                                <span class="meter" aria-hidden="true"><span :style="{ width: `${u.percent}%` }"></span></span>
                                <span class="num">{{ u.percent }}%</span>
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card" aria-labelledby="h-stockr">
        <h2 id="h-stockr">Magazyn</h2>
        <div class="table-wrap">
            <table class="stack">
                <thead><tr><th scope="col">Salon</th><th scope="col" class="num">Wartość stanu (dziś)</th><th scope="col" class="num">Zużycie w okresie</th><th scope="col" class="num">Poniżej progu</th></tr></thead>
                <tbody>
                    <tr v-for="s in stock" :key="s.salon">
                        <td data-label="Salon">{{ s.salon }}</td>
                        <td data-label="Wartość stanu" class="num">{{ s.value }}</td>
                        <td data-label="Zużycie" class="num">{{ s.usage }}</td>
                        <td data-label="Poniżej progu" class="num">{{ s.low_items }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
