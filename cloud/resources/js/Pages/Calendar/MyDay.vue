<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import SunArc from '@/Components/SunArc.vue';
import type { Visit } from '@/types';
import { addDays, formatLongDay } from '@/format';
import { useCalendarRules } from '@/calendarRules';

defineOptions({ layout: AppLayout });

const props = defineProps<{ date: string; visits: (Visit & { clientNotes: string | null })[]; bookedMinutes: number; nextVisitDay: string | null }>();

const hours = computed(() => `${Math.floor(props.bookedMinutes / 60)} h ${props.bookedMinutes % 60} min`);
const { today } = useCalendarRules();

function close(id: number, status: 'completed' | 'no_show'): void {
    router.post(`/wizyty/${id}/wynik`, { status }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Mój dzień" />
    <PageHeader title="Mój dzień" :lead="`${formatLongDay(date)} · ${visits.length} wizyt, ${hours}`" />
    <nav class="daynav" aria-label="Dzień" style="margin-bottom: 16px">
        <Link :href="`/moj-dzien?data=${addDays(date, -1)}`" class="btn btn-small">Poprzedni</Link>
        <Link href="/moj-dzien" class="btn btn-small" :aria-current="date === today ? 'date' : undefined">Dziś</Link>
        <Link :href="`/moj-dzien?data=${addDays(date, 1)}`" class="btn btn-small">Następny</Link>
    </nav>

    <ol v-if="visits.length" class="visit-list">
        <li v-for="v in visits" :key="v.id" class="card" style="padding: 12px">
            <div style="display: flex; gap: 12px; align-items: flex-start; justify-content: space-between">
                <div>
                    <p class="label" style="margin: 0"><SunArc :hour="Number(v.start.slice(0, 2))" /> {{ v.start }}–{{ v.end }}</p>
                    <h2 style="font-size: 20px; line-height: 28px">{{ v.client }}</h2>
                    <p class="muted" style="margin: 0">{{ v.service }} · {{ v.price }}</p>
                    <p v-if="v.clientNotes" style="margin: 8px 0 0; font-size: 14px">Notatka: {{ v.clientNotes }}</p>
                </div>
                <StatusBadge :status="v.status" :label="v.statusLabel" />
            </div>
            <div v-if="v.status === 'booked'" class="toolbar" style="margin-top: 12px">
                <button type="button" class="btn btn-primary btn-small" @click="close(v.id, 'completed')">Zakończona</button>
                <button type="button" class="btn btn-small" @click="close(v.id, 'no_show')">Nie przyszła</button>
                <Link :href="`/wizyty/${v.id}`" class="btn btn-quiet btn-small">Szczegóły</Link>
            </div>
        </li>
    </ol>
    <div v-else class="empty">
        <p style="margin: 0">Brak wizyt tego dnia.</p>
        <p v-if="nextVisitDay" style="margin: 8px 0 0">
            Najbliższe wizyty: <Link :href="`/moj-dzien?data=${nextVisitDay}`">{{ formatLongDay(nextVisitDay).replace(',', '') }}</Link>
        </p>
    </div>
</template>
