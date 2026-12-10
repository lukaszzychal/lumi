<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';

defineOptions({ layout: AppLayout });

defineProps<{
    salons: { id: number; name: string; address: string; phone: string; staff: number; hours: Record<string, [string, string] | null> }[];
    canCreate: boolean;
    limitMessage: string | null;
    usage: { used: number; limit: number } | null;
}>();

const dayNames = ['', 'Pn', 'Wt', 'Śr', 'Cz', 'Pt', 'Sb', 'Nd'];
const adding = ref(false);
const form = useForm({ name: '', street: '', city: 'Warszawa', phone: '' });
</script>

<template>
    <Head title="Salony" />
    <PageHeader title="Salony" :lead="usage ? `${usage.used} z ${usage.limit} w planie` : undefined">
        <button v-if="canCreate" type="button" class="btn btn-primary" :aria-expanded="adding" aria-controls="new-salon" @click="adding = !adding">Dodaj salon</button>
        <Link v-else href="/abonament" class="btn">Zmień plan, aby dodać salon</Link>
    </PageHeader>
    <p v-if="limitMessage" class="muted">{{ limitMessage }}</p>

    <form v-if="adding" id="new-salon" class="card form-grid" style="margin-bottom: 16px" novalidate @submit.prevent="form.post('/salony', { onSuccess: () => { form.reset(); adding = false; } })">
        <div class="form-grid two">
            <div class="field"><label for="s-name">Nazwa</label><input id="s-name" v-model="form.name" type="text" :aria-invalid="form.errors.name ? 'true' : undefined" /><p v-if="form.errors.name" class="error">{{ form.errors.name }}</p></div>
            <div class="field"><label for="s-phone">Telefon</label><input id="s-phone" v-model="form.phone" type="tel" /><p v-if="form.errors.phone" class="error">{{ form.errors.phone }}</p></div>
            <div class="field"><label for="s-street">Ulica i numer</label><input id="s-street" v-model="form.street" type="text" /><p v-if="form.errors.street" class="error">{{ form.errors.street }}</p></div>
            <div class="field"><label for="s-city">Miasto</label><input id="s-city" v-model="form.city" type="text" /></div>
        </div>
        <div class="toolbar"><button type="submit" class="btn btn-primary" :disabled="form.processing">Dodaj salon</button></div>
    </form>

    <div class="grid two">
        <section v-for="s in salons" :key="s.id" class="card" :aria-labelledby="`salon-${s.id}`">
            <h2 :id="`salon-${s.id}`">{{ s.name }}</h2>
            <p class="muted">{{ s.address }} · {{ s.phone }} · {{ s.staff }} osób w zespole</p>
            <dl class="facts" style="font-size: 14px">
                <template v-for="d in 7" :key="d">
                    <dt>{{ dayNames[d] }}</dt>
                    <dd class="num">{{ s.hours[d] ? `${s.hours[d]![0]}–${s.hours[d]![1]}` : 'zamknięte' }}</dd>
                </template>
            </dl>
            <p style="margin-top: 12px"><Link :href="`/kalendarz?salon=${s.id}`">Kalendarz</Link> · <Link :href="`/magazyn?salon=${s.id}`">Magazyn</Link></p>
        </section>
    </div>
</template>
