<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SalonPicker from '@/Components/SalonPicker.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import type { Option, Visit } from '@/types';
import { addDays, formatLongDay, toMinutes } from '@/format';
import { layoutDay } from '@/calendar';
import { useCalendarRules } from '@/calendarRules';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    salon: Option;
    salons: Option[];
    date: string;
    hours: [string, string] | null;
    stylists: Option[];
    visits: Visit[];
    canBook: boolean;
}>();

const { today, gridMinutes } = useCalendarRules();
const grid = computed(() => layoutDay(props.hours, props.stylists, props.visits, gridMinutes.value));
const nowRow = computed(() => {
    if (props.date !== today.value || !props.hours) return null;
    const now = new Date();
    const minutes = now.getHours() * 60 + now.getMinutes();
    const open = toMinutes(props.hours[0]);
    const close = toMinutes(props.hours[1]);
    return minutes >= open && minutes <= close ? (minutes - open) / gridMinutes.value : null;
});

function dayUrl(delta: number): string {
    return `/kalendarz?salon=${props.salon.id}&data=${addDays(props.date, delta)}`;
}

function bookUrl(stylistId?: number): string {
    const q = new URLSearchParams({ salon: String(props.salon.id), data: props.date });
    if (stylistId) q.set('stylistka', String(stylistId));
    return `/wizyty/nowa?${q.toString()}`;
}

const byStylist = computed(() =>
    props.stylists.map((s) => ({ ...s, visits: props.visits.filter((v) => v.stylistId === s.id) })),
);
</script>

<template>
    <Head :title="`Kalendarz: ${salon.name}`" />
    <PageHeader :title="salon.name" :lead="formatLongDay(date)">
        <SalonPicker :salons="salons" :current="salon.id" path="/kalendarz" :extra="{ data: date }" />
        <Link v-if="canBook" :href="bookUrl()" class="btn btn-primary">Nowa wizyta</Link>
    </PageHeader>

    <nav class="daynav" aria-label="Dzień" style="margin-bottom: 16px">
        <Link :href="dayUrl(-1)" class="btn btn-small" preserve-scroll>Poprzedni dzień</Link>
        <Link :href="`/kalendarz?salon=${salon.id}`" class="btn btn-small" :aria-current="date === today ? 'date' : undefined">Dziś</Link>
        <Link :href="dayUrl(1)" class="btn btn-small" preserve-scroll>Następny dzień</Link>
    </nav>

    <p v-if="!hours" class="empty">Salon jest tego dnia zamknięty.</p>
    <template v-else>
        <h2 class="sr-only">Grafik stylistek</h2>
        <!-- Desktop: stylists as columns. Visits are links placed on a 15-minute grid. -->
        <div class="cal">
            <div
                class="cal-grid"
                :style="{ gridTemplateColumns: `56px repeat(${stylists.length}, minmax(150px, 1fr))`, gridTemplateRows: `40px repeat(${grid.rows}, var(--row))` }"
            >
                <div class="cal-head">
                    <div style="grid-column: 1; grid-row: 1" aria-hidden="true"></div>
                    <div v-for="(s, i) in stylists" :key="s.id" :style="{ gridColumn: i + 2, gridRow: 1 }">
                        <span>{{ s.name }}</span>
                        <Link v-if="canBook" :href="bookUrl(s.id)" class="btn btn-small btn-quiet" :aria-label="`Umów wizytę: ${s.name}`">Umów</Link>
                    </div>
                </div>
                <template v-for="slot in grid.slots" :key="slot.row">
                    <div v-if="slot.label" class="cal-time" :class="{ first: slot.row === 0 }" :style="{ gridColumn: 1, gridRow: slot.row + 2 }" aria-hidden="true">{{ slot.label }}</div>
                    <div
                        v-for="(s, i) in stylists"
                        :key="`${slot.row}-${s.id}`"
                        class="cal-slot"
                        :class="{ hour: slot.endsHour }"
                        :style="{ gridColumn: i + 2, gridRow: slot.row + 2 }"
                        aria-hidden="true"
                    ></div>
                </template>
                <Link
                    v-for="v in grid.placed"
                    :key="v.visit.id"
                    :href="`/wizyty/${v.visit.id}`"
                    class="cal-visit"
                    :class="`status-${v.visit.status}`"
                    :style="{ gridColumn: v.column + 2, gridRow: `${v.row + 2} / span ${v.span}` }"
                >
                    <strong>{{ v.visit.start }}–{{ v.visit.end }} {{ v.visit.client }}</strong>
                    {{ v.visit.service }}
                    <span v-if="v.visit.status !== 'booked'"> · {{ v.visit.statusLabel }}</span>
                </Link>
                <div v-if="nowRow !== null" class="cal-now" :style="{ top: `calc(40px + ${nowRow} * var(--row))` }" aria-hidden="true"></div>
            </div>
        </div>

        <!-- Phones: the same day as a list per stylist. -->
        <div class="cal-list stack-md">
            <section v-for="s in byStylist" :key="s.id" :aria-labelledby="`st-${s.id}`">
                <div class="page-head" style="margin-bottom: 8px">
                    <h3 :id="`st-${s.id}`">{{ s.name }}</h3>
                    <Link v-if="canBook" :href="bookUrl(s.id)" class="btn btn-small" :aria-label="`Umów wizytę: ${s.name}`">Umów</Link>
                </div>
                <ul v-if="s.visits.length" class="visit-list">
                    <li v-for="v in s.visits" :key="v.id">
                        <Link :href="`/wizyty/${v.id}`" class="visit-item">
                            <span class="time num">{{ v.start }}<small>do {{ v.end }}</small></span>
                            <span><strong>{{ v.client }}</strong><br /><span class="muted">{{ v.service }}</span></span>
                            <StatusBadge v-if="v.status !== 'booked'" :status="v.status" :label="v.statusLabel" />
                        </Link>
                    </li>
                </ul>
                <p v-else class="empty">Wolny dzień w grafiku.</p>
            </section>
        </div>
    </template>
</template>
