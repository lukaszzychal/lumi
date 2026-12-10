<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { Option } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    people: { id: number; name: string; email: string; role: string; salon: string }[];
    salons: Option[];
    roles: { value: string; label: string }[];
    canAdd: boolean;
    limitMessage: string | null;
}>();

const adding = ref(false);
const form = useForm({ name: '', email: '', role: props.roles[1]?.value ?? props.roles[0]?.value ?? 'stylist', salon_id: props.salons[0]?.id ?? null });
</script>

<template>
    <Head title="Zespół" />
    <PageHeader title="Zespół" :lead="`${people.length} kont`">
        <button v-if="canAdd" type="button" class="btn btn-primary" :aria-expanded="adding" aria-controls="new-person" @click="adding = !adding">Dodaj osobę</button>
    </PageHeader>
    <p v-if="limitMessage" class="flash flash-error">{{ limitMessage }}</p>

    <form v-if="adding" id="new-person" class="card form-grid" style="margin-bottom: 16px" novalidate @submit.prevent="form.post('/zespol', { onSuccess: () => { form.reset(); adding = false; } })">
        <h2>Nowa osoba</h2>
        <p class="muted" style="font-size: 14px">Konto dostaje losowe hasło; w prawdziwej instalacji osoba ustawia własne z linku w e-mailu.</p>
        <div class="form-grid two">
            <div class="field"><label for="t-name">Imię i nazwisko</label><input id="t-name" v-model="form.name" type="text" :aria-invalid="form.errors.name ? 'true' : undefined" /><p v-if="form.errors.name" class="error">{{ form.errors.name }}</p></div>
            <div class="field"><label for="t-email">E-mail</label><input id="t-email" v-model="form.email" type="email" :aria-invalid="form.errors.email ? 'true' : undefined" /><p v-if="form.errors.email" class="error">{{ form.errors.email }}</p></div>
            <div class="field"><label for="t-role">Rola</label><select id="t-role" v-model="form.role"><option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option></select></div>
            <div class="field"><label for="t-salon">Salon</label><select id="t-salon" v-model="form.salon_id"><option v-for="s in salons" :key="s.id" :value="s.id">{{ s.name }}</option></select></div>
        </div>
        <div class="toolbar"><button type="submit" class="btn btn-primary" :disabled="form.processing">Dodaj</button></div>
    </form>

    <div class="card table-wrap" style="padding: 0">
        <table class="stack">
            <thead><tr><th scope="col">Osoba</th><th scope="col">Rola</th><th scope="col">Salon</th></tr></thead>
            <tbody>
                <tr v-for="p in people" :key="p.id">
                    <td data-label="Osoba">{{ p.name }}<br /><span class="muted">{{ p.email }}</span></td>
                    <td data-label="Rola">{{ p.role }}</td>
                    <td data-label="Salon">{{ p.salon }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
