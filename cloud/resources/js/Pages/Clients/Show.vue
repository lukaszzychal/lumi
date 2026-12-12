<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import type { Option, Removal, Visit } from '@/types';
import RemoveButton from '@/Components/RemoveButton.vue';
import { formatDay } from '@/format';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    client: { id: number; name: string; salon: string; salonId: number; smsConsent: boolean; phoneFull: string | null; phoneRaw: string | null; email: string | null; notes: string | null; firstName: string; lastName: string };
    visits: Visit[];
    salons: Option[];
    canEdit: boolean;
    anonymised: boolean;
    removal: Removal | null;
}>();

const form = useForm({
    salon_id: props.client.salonId,
    first_name: props.client.firstName,
    last_name: props.client.lastName,
    phone: props.client.phoneRaw ?? '',
    email: props.client.email ?? '',
    sms_consent: props.client.smsConsent,
    notes: props.client.notes ?? '',
});
</script>

<template>
    <Head :title="client.name" />
    <PageHeader :title="client.name" :lead="client.salon">
        <Link v-if="!anonymised" :href="`/wizyty/nowa?salon=${client.salonId}&klient=${client.id}`" class="btn btn-primary">Umów wizytę</Link>
        <RemoveButton v-if="removal" :removal="removal" :name="client.name" />
    </PageHeader>
    <p v-if="anonymised" class="flash flash-info">Dane osobowe usunięte (RODO). Wizyty zostały w historii i raportach bez danych osobowych.</p>
    <div class="grid two">
        <section class="card" aria-labelledby="h-edit">
            <h2 id="h-edit">Dane</h2>
            <form v-if="canEdit" class="form-grid" novalidate @submit.prevent="form.put(`/klienci/${client.id}`, { preserveScroll: true })">
                <div class="form-grid two">
                    <div class="field"><label for="f-first">Imię</label><input id="f-first" v-model="form.first_name" type="text" :aria-invalid="form.errors.first_name ? 'true' : undefined" /><p v-if="form.errors.first_name" class="error">{{ form.errors.first_name }}</p></div>
                    <div class="field"><label for="f-last">Nazwisko</label><input id="f-last" v-model="form.last_name" type="text" :aria-invalid="form.errors.last_name ? 'true' : undefined" /><p v-if="form.errors.last_name" class="error">{{ form.errors.last_name }}</p></div>
                    <div class="field"><label for="f-phone">Telefon</label><input id="f-phone" v-model="form.phone" type="tel" :aria-invalid="form.errors.phone ? 'true' : undefined" /><p v-if="form.errors.phone" class="error">{{ form.errors.phone }}</p></div>
                    <div class="field"><label for="f-email">E-mail</label><input id="f-email" v-model="form.email" type="email" :aria-invalid="form.errors.email ? 'true' : undefined" /><p v-if="form.errors.email" class="error">{{ form.errors.email }}</p></div>
                </div>
                <div v-if="salons.length > 1" class="field"><label for="f-salon">Salon</label><select id="f-salon" v-model="form.salon_id"><option v-for="s in salons" :key="s.id" :value="s.id">{{ s.name }}</option></select></div>
                <div class="field"><label for="f-notes">Notatka (widzi ją stylistka)</label><textarea id="f-notes" v-model="form.notes" maxlength="1000"></textarea></div>
                <label class="check"><input v-model="form.sms_consent" type="checkbox" /> Zgoda na przypomnienia SMS</label>
                <div class="toolbar"><button type="submit" class="btn" :disabled="form.processing || !form.isDirty">Zapisz zmiany</button></div>
            </form>
            <p v-else class="muted">Tej karty nie można już edytować.</p>
        </section>
        <section class="card" aria-labelledby="h-hist">
            <h2 id="h-hist">Historia wizyt</h2>
            <div v-if="visits.length" class="table-wrap">
                <table class="stack">
                    <thead><tr><th scope="col">Termin</th><th scope="col">Usługa</th><th scope="col">Status</th><th scope="col" class="num">Cena</th></tr></thead>
                    <tbody>
                        <tr v-for="v in visits" :key="v.id">
                            <td data-label="Termin"><Link :href="`/wizyty/${v.id}`">{{ formatDay(v.date) }} {{ v.start }}</Link></td>
                            <td data-label="Usługa">{{ v.service }}<br /><span class="muted">{{ v.stylist }}</span></td>
                            <td data-label="Status"><StatusBadge :status="v.status" :label="v.statusLabel" /></td>
                            <td data-label="Cena" class="num">{{ v.price }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="empty">Jeszcze bez wizyt.</p>
        </section>
    </div>
</template>
