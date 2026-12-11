<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import SlotPicker from '@/Components/SlotPicker.vue';
import type { Option, Visit } from '@/types';
import { formatLongDay } from '@/format';
import { useCalendarRules } from '@/calendarRules';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    visit: Visit & { salon: string; salonId: number; notes: string | null; clientId: number; clientPhone: string | null };
    stylists: Option[];
    back: { href: string; label: string };
    can: { move: boolean; cancel: boolean; close: boolean; seeClient: boolean };
}>();

const { today } = useCalendarRules();
const move = useForm({ stylist_id: props.visit.stylistId, date: props.visit.date < today.value ? today.value : props.visit.date, time: null as string | null });
const moveQuery = computed(() => ({ wizyta: props.visit.id, data: move.date, stylistka: move.stylist_id }));

function close(status: 'completed' | 'no_show' | 'cancelled'): void {
    if (status === 'cancelled' && !window.confirm('Odwołać tę wizytę? Termin wróci do wolnych.')) return;
    router.post(`/wizyty/${props.visit.id}/wynik`, { status }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Wizyta: ${visit.client}`" />
    <PageHeader :title="visit.client" :lead="`${visit.service} · ${formatLongDay(visit.date)}, ${visit.start}–${visit.end}`">
        <Link :href="back.href" class="btn">{{ back.label }}</Link>
    </PageHeader>

    <div class="grid two">
        <section class="card" aria-labelledby="h-facts">
            <h2 id="h-facts">Szczegóły</h2>
            <dl class="facts">
                <dt>Status</dt><dd><StatusBadge :status="visit.status" :label="visit.statusLabel" /></dd>
                <dt>Salon</dt><dd>{{ visit.salon }}</dd>
                <dt>Stylistka</dt><dd>{{ visit.stylist }}</dd>
                <dt>Cena</dt><dd class="num">{{ visit.price }}</dd>
                <dt>Telefon</dt><dd>{{ visit.clientPhone ?? 'brak' }}</dd>
                <template v-if="visit.notes"><dt>Notatka</dt><dd>{{ visit.notes }}</dd></template>
            </dl>
            <p v-if="can.seeClient" style="margin-top: 12px"><Link :href="`/klienci/${visit.clientId}`">Karta klienta i historia wizyt</Link></p>
            <div v-if="can.close || can.cancel" class="toolbar" style="margin-top: 16px">
                <button v-if="can.close" type="button" class="btn btn-primary" @click="close('completed')">Zakończona</button>
                <button v-if="can.close" type="button" class="btn" @click="close('no_show')">Nie przyszła</button>
                <button v-if="can.cancel" type="button" class="btn btn-danger" @click="close('cancelled')">Odwołaj</button>
            </div>
        </section>

        <section v-if="can.move" class="card" aria-labelledby="h-move">
            <h2 id="h-move">Przenieś</h2>
            <form class="form-grid" novalidate @submit.prevent="move.put(`/wizyty/${visit.id}/termin`, { preserveScroll: true })">
                <div class="field">
                    <label for="m-stylist">Stylistka</label>
                    <select id="m-stylist" v-model="move.stylist_id">
                        <option v-for="s in stylists" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                </div>
                <div class="field">
                    <label for="m-date">Dzień</label>
                    <input id="m-date" v-model="move.date" type="date" :min="today" required style="max-width: 220px" />
            <p v-if="move.date" class="hint" aria-live="polite">{{ formatLongDay(move.date) }}</p>
                    <p v-if="move.errors.date" class="error">{{ move.errors.date }}</p>
                </div>
                <SlotPicker v-model="move.time" :query="moveQuery" :any-stylist="false" :error="move.errors.time" />
                <button type="submit" class="btn" :disabled="move.processing || !move.time">Przenieś wizytę</button>
            </form>
        </section>
    </div>
</template>
