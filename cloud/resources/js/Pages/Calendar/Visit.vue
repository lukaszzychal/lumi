<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import SlotPicker from '@/Components/SlotPicker.vue';
import type { Option, Removal, Visit } from '@/types';
import RemoveButton from '@/Components/RemoveButton.vue';
import { formatLongDay } from '@/format';
import { useCalendarRules } from '@/calendarRules';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    visit: Visit & { salon: string; salonId: number; notes: string | null; clientId: number; clientPhone: string | null };
    stylists: Option[];
    offers: { id: number; name: string; category: string; minutes: number; price: string }[];
    offerId: number | null;
    back: { href: string; label: string };
    can: { edit: boolean; cancel: boolean; close: boolean; seeClient: boolean };
    removal: Removal | null;
}>();

const { today } = useCalendarRules();
const upcoming = props.visit.date >= today.value;
const edit = useForm({
    salon_service_id: props.offerId,
    stylist_id: props.visit.stylistId,
    date: upcoming ? props.visit.date : today.value,
    time: (upcoming ? props.visit.start : null) as string | null,
    notes: props.visit.notes ?? '',
});
const editQuery = computed(() => ({ wizyta: props.visit.id, usluga: edit.salon_service_id, data: edit.date, stylistka: edit.stylist_id }));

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

        <section v-if="can.edit" class="card" aria-labelledby="h-edit">
            <h2 id="h-edit">Edytuj wizytę</h2>
            <form class="form-grid" novalidate @submit.prevent="edit.put(`/wizyty/${visit.id}`, { preserveScroll: true })">
                <div class="field">
                    <label for="e-service">Usługa</label>
                    <select id="e-service" v-model="edit.salon_service_id" :aria-invalid="edit.errors.salon_service_id ? 'true' : undefined">
                        <option v-for="o in offers" :key="o.id" :value="o.id">{{ o.name }} ({{ o.minutes }} min, {{ o.price }})</option>
                    </select>
                    <p v-if="edit.errors.salon_service_id" class="error">{{ edit.errors.salon_service_id }}</p>
                </div>
                <div class="field">
                    <label for="m-stylist">Stylistka</label>
                    <select id="m-stylist" v-model="edit.stylist_id">
                        <option v-for="s in stylists" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                </div>
                <div class="field">
                    <label for="m-date">Dzień</label>
                    <input id="m-date" v-model="edit.date" type="date" :min="today" required style="max-width: 220px" />
                    <p v-if="edit.date" class="hint" aria-live="polite">{{ formatLongDay(edit.date) }}</p>
                    <p v-if="edit.errors.date" class="error">{{ edit.errors.date }}</p>
                </div>
                <SlotPicker v-model="edit.time" :query="editQuery" :any-stylist="false" :error="edit.errors.time" />
                <div class="field">
                    <label for="e-notes">Notatka</label>
                    <textarea id="e-notes" v-model="edit.notes" maxlength="1000"></textarea>
                </div>
                <button type="submit" class="btn" :disabled="edit.processing || !edit.time">Zapisz zmiany</button>
            </form>
        </section>
        <section v-if="removal" class="card" aria-labelledby="h-remove">
            <h2 id="h-remove">Usuń wizytę</h2>
            <p class="muted" style="font-size: 14px">Usunąć można tylko odwołaną wizytę; zakończone i nieodbyte zostają w historii i raportach.</p>
            <RemoveButton :removal="removal" :name="visit.client" />
        </section>
    </div>
</template>
