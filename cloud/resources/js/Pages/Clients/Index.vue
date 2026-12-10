<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pager from '@/Components/Pager.vue';
import type { Option, Paginated } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    clients: Paginated<{ id: number; name: string; phone: string | null; salon: string; smsConsent: boolean }>;
    search: string;
    salons: Option[];
    defaultSalonId: number | null;
}>();

const query = ref(props.search);
const adding = ref(false);
const form = useForm({ salon_id: props.defaultSalonId ?? props.salons[0]?.id ?? null, first_name: '', last_name: '', phone: '', email: '', sms_consent: true, notes: '' });

function find(): void {
    router.get('/klienci', query.value ? { szukaj: query.value } : {}, { preserveState: true });
}
</script>

<template>
    <Head title="Klienci" />
    <PageHeader title="Klienci" :lead="`${clients.total} osób`">
        <button type="button" class="btn btn-primary" :aria-expanded="adding" aria-controls="new-client" @click="adding = !adding">Dodaj klienta</button>
    </PageHeader>

    <form v-if="adding" id="new-client" class="card form-grid" style="margin-bottom: 16px" novalidate @submit.prevent="form.post('/klienci')">
        <h2>Nowy klient</h2>
        <div class="form-grid two">
            <div class="field">
                <label for="c-first">Imię</label>
                <input id="c-first" v-model="form.first_name" type="text" autocomplete="off" :aria-invalid="form.errors.first_name ? 'true' : undefined" aria-describedby="c-first-e" />
                <p v-if="form.errors.first_name" id="c-first-e" class="error">{{ form.errors.first_name }}</p>
            </div>
            <div class="field">
                <label for="c-last">Nazwisko</label>
                <input id="c-last" v-model="form.last_name" type="text" autocomplete="off" :aria-invalid="form.errors.last_name ? 'true' : undefined" aria-describedby="c-last-e" />
                <p v-if="form.errors.last_name" id="c-last-e" class="error">{{ form.errors.last_name }}</p>
            </div>
            <div class="field">
                <label for="c-phone">Telefon komórkowy</label>
                <input id="c-phone" v-model="form.phone" type="tel" inputmode="tel" autocomplete="off" :aria-invalid="form.errors.phone ? 'true' : undefined" aria-describedby="c-phone-e" />
                <p v-if="form.errors.phone" id="c-phone-e" class="error">{{ form.errors.phone }}</p>
            </div>
            <div class="field">
                <label for="c-email">E-mail</label>
                <input id="c-email" v-model="form.email" type="email" autocomplete="off" :aria-invalid="form.errors.email ? 'true' : undefined" aria-describedby="c-email-e" />
                <p v-if="form.errors.email" id="c-email-e" class="error">{{ form.errors.email }}</p>
            </div>
            <div v-if="salons.length > 1" class="field">
                <label for="c-salon">Salon</label>
                <select id="c-salon" v-model="form.salon_id"><option v-for="s in salons" :key="s.id" :value="s.id">{{ s.name }}</option></select>
            </div>
        </div>
        <label class="check"><input v-model="form.sms_consent" type="checkbox" /> Zgoda na przypomnienia SMS</label>
        <div class="toolbar"><button type="submit" class="btn btn-primary" :disabled="form.processing">Zapisz</button></div>
    </form>

    <form role="search" class="toolbar" style="margin-bottom: 16px" @submit.prevent="find">
        <label for="q" class="sr-only">Szukaj klienta</label>
        <input id="q" v-model="query" type="search" placeholder="Imię, nazwisko, e-mail lub telefon" style="max-width: 360px" />
        <button type="submit" class="btn">Szukaj</button>
    </form>

    <div v-if="clients.data.length" class="card table-wrap" style="padding: 0">
        <table class="stack">
            <caption class="sr-only">Lista klientów</caption>
            <thead><tr><th scope="col">Klient</th><th scope="col">Telefon</th><th scope="col">Salon</th><th scope="col">SMS</th></tr></thead>
            <tbody>
                <tr v-for="c in clients.data" :key="c.id">
                    <td data-label="Klient"><Link :href="`/klienci/${c.id}`">{{ c.name }}</Link></td>
                    <td data-label="Telefon" class="num">{{ c.phone ?? '–' }}</td>
                    <td data-label="Salon">{{ c.salon }}</td>
                    <td data-label="SMS">{{ c.smsConsent ? 'tak' : 'nie' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <p v-else class="empty">Nikogo nie znaleziono.</p>
    <Pager :links="clients.links" />
</template>
