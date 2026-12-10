<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import type { Option, Visit } from '@/types';
import { formatLongDay } from '@/format';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    visit: Visit & { salon: string; salonId: number; notes: string | null; clientId: number; clientPhone: string | null };
    stylists: Option[];
    can: { move: boolean; cancel: boolean; close: boolean; seeClient: boolean };
}>();

const move = useForm({ stylist_id: props.visit.stylistId, date: props.visit.date, time: props.visit.start });

function close(status: 'completed' | 'no_show' | 'cancelled'): void {
    if (status === 'cancelled' && !window.confirm('Odwołać tę wizytę? Termin wróci do wolnych.')) return;
    router.post(`/wizyty/${props.visit.id}/wynik`, { status }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Wizyta: ${visit.client}`" />
    <PageHeader :title="visit.client" :lead="`${visit.service} · ${formatLongDay(visit.date)}, ${visit.start}–${visit.end}`">
        <Link :href="`/kalendarz?salon=${visit.salonId}&data=${visit.date}`" class="btn">Wróć do kalendarza</Link>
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
                <div class="form-grid two">
                    <div class="field"><label for="m-date">Dzień</label><input id="m-date" v-model="move.date" type="date" /></div>
                    <div class="field">
                        <label for="m-time">Godzina</label>
                        <input id="m-time" v-model="move.time" type="time" step="900" :aria-invalid="move.errors.time ? 'true' : undefined" aria-describedby="m-time-error" />
                        <p v-if="move.errors.time" id="m-time-error" class="error" role="alert">{{ move.errors.time }}</p>
                    </div>
                </div>
                <button type="submit" class="btn" :disabled="move.processing">Przenieś wizytę</button>
            </form>
        </section>
    </div>
</template>
