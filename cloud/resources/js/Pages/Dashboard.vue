<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import BarChart from '@/Components/BarChart.vue';
import type { Visit } from '@/types';
import { formatDay, formatMoney } from '@/format';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    scope: string;
    kpi: { todayVisits: number; weekRevenue: string; todayUtilisation: number; lowStock: number };
    revenueBySalon: { salon: string; revenue_grosz: number; revenue: string }[];
    revenueByDay: { day: string; revenue_grosz: number }[];
    lowStock: { product: string; salon: string; quantity: number; unit: string; salonId: number }[];
    next: Visit[];
    seesReports: boolean;
}>();

const salonRows = computed(() => props.revenueBySalon.map((r) => ({ label: r.salon, value: r.revenue_grosz, display: r.revenue })));
const dayRows = computed(() => props.revenueByDay.map((r) => ({ label: formatDay(r.day), value: r.revenue_grosz, display: formatMoney(r.revenue_grosz) })));
</script>

<template>
    <Head title="Pulpit" />
    <PageHeader title="Pulpit" :lead="`${scope}: dzisiaj i ostatnie 7 dni`">
        <Link href="/wizyty/nowa" class="btn btn-primary">Nowa wizyta</Link>
    </PageHeader>

    <section aria-label="Najważniejsze liczby" class="kpis">
        <div class="kpi"><span class="label">Wizyty dziś</span><span class="value num">{{ kpi.todayVisits }}</span></div>
        <div class="kpi"><span class="label">Obłożenie dziś</span><span class="value num">{{ kpi.todayUtilisation }}%</span><span class="sub">czasu stylistek</span></div>
        <div class="kpi"><span class="label">Przychód 7 dni</span><span class="value num">{{ kpi.weekRevenue }}</span><span class="sub">zakończone usługi</span></div>
        <div class="kpi"><span class="label">Niski stan</span><span class="value num">{{ kpi.lowStock }}</span><span class="sub">produktów</span></div>
    </section>

    <div class="grid three">
        <section class="card" aria-labelledby="h-rev">
            <h2 id="h-rev">Przychód</h2>
            <BarChart v-if="salonRows.length > 1" title="Salony, ostatnie 7 dni" :rows="salonRows" value-label="Przychód" />
            <BarChart title="Dzień po dniu" :rows="dayRows" value-label="Przychód" orientation="vertical" />
            <p v-if="seesReports" style="margin-top: 12px"><Link href="/raporty">Pełne raporty i eksport CSV</Link></p>
        </section>
        <div class="stack-md">
            <section class="card" aria-labelledby="h-next">
                <h2 id="h-next">Najbliższe wizyty</h2>
                <ul v-if="next.length" class="visit-list">
                    <li v-for="v in next" :key="v.id">
                        <Link :href="`/wizyty/${v.id}`" class="visit-item">
                            <span class="time num">{{ v.start }}<small>{{ formatDay(v.date) }}</small></span>
                            <span><strong>{{ v.client }}</strong><br /><span class="muted">{{ v.service }} · {{ v.stylist }}</span></span>
                        </Link>
                    </li>
                </ul>
                <p v-else class="empty">Brak zaplanowanych wizyt.</p>
            </section>
            <section v-if="lowStock.length" class="card" aria-labelledby="h-low">
                <h2 id="h-low">Do zamówienia</h2>
                <ul class="stack-sm" style="padding-left: 18px; margin: 0">
                    <li v-for="item in lowStock" :key="`${item.salonId}-${item.product}`">
                        <Link :href="`/magazyn?salon=${item.salonId}`">{{ item.product }}</Link>
                        <span class="muted"> · {{ item.salon }}: {{ item.quantity }} {{ item.unit }}</span>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
