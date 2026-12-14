<script setup lang="ts">
import Hint from '@/Components/Hint.vue';
import { hints } from '@/hints';
import { nextTick, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import RemoveButton from '@/Components/RemoveButton.vue';
import type { Removal } from '@/types';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { useCalendarRules } from '@/calendarRules';

defineOptions({ layout: AppLayout });

const { gridMinutes } = useCalendarRules();

type Week = Record<string, [string, string] | null>;
interface SalonRow { id: number; name: string; street: string; city: string; phone: string; staff: number; hours: Week; canEdit: boolean; closed: boolean; demo: boolean; canReopen: boolean; removal: Removal | null }

defineProps<{
    salons: SalonRow[];
    isOwner: boolean;
    canCreate: boolean;
    limitMessage: string | null;
    usage: { used: number; limit: number } | null;
}>();

const dayNames = ['', 'Poniedziałek', 'Wtorek', 'Środa', 'Czwartek', 'Piątek', 'Sobota', 'Niedziela'];
const shortDays = ['', 'Pn', 'Wt', 'Śr', 'Cz', 'Pt', 'Sb', 'Nd'];
const days = [1, 2, 3, 4, 5, 6, 7];

function hoursForm(week: Week | null): Record<number, { closed: boolean; open: string; close: string }> {
    return Object.fromEntries(days.map((d) => {
        const h = week?.[d] ?? null;
        const fallback: [string, string] = d === 6 ? ['09:00', '16:00'] : ['09:00', '20:00'];
        return [d, { closed: week ? h === null : d === 7, open: (h ?? fallback)[0], close: (h ?? fallback)[1] }];
    }));
}

const open = ref(false);
const editing = ref<SalonRow | null>(null);
const form = useForm({ name: '', street: '', city: 'Warszawa', phone: '', hours: hoursForm(null) });

async function show(salon: SalonRow | null): Promise<void> {
    editing.value = salon;
    form.defaults(salon
        ? { name: salon.name, street: salon.street, city: salon.city, phone: salon.phone, hours: hoursForm(salon.hours) }
        : { name: '', street: '', city: 'Warszawa', phone: '', hours: hoursForm(null) });
    form.reset();
    form.clearErrors();
    open.value = true;
    await nextTick();
    document.getElementById('salon-form')?.scrollIntoView({ block: 'start' });
    document.getElementById('s-name')?.focus();
}

function close(): void {
    open.value = false;
    editing.value = null;
}

function submit(): void {
    const options = { preserveScroll: true, onSuccess: close };
    if (editing.value) form.put(`/salony/${editing.value.id}`, options);
    else form.post('/salony', options);
}

function hourError(day: number): string | undefined {
    const errors = form.errors as Record<string, string | undefined>;
    return errors[`hours.${day}.open`] ?? errors[`hours.${day}.close`];
}

</script>

<template>
    <Head :title="isOwner ? 'Salony' : 'Salon'" />
    <PageHeader :title="isOwner ? 'Salony' : 'Salon'" :lead="isOwner && usage ? `${usage.used} z ${usage.limit} salonów w planie` : undefined">
        <template v-if="isOwner && usage" #lead-hint><Hint :text="hints.salons" about="limit salonów w planie" /></template>
        <button v-if="canCreate" type="button" class="btn btn-primary" @click="show(null)">Dodaj salon</button>
        <Link v-else-if="isOwner" href="/abonament" class="btn">Zmień plan, aby dodać salon</Link>
    </PageHeader>
    <p v-if="limitMessage" class="flash flash-error">{{ limitMessage }}</p>

    <form v-if="open" id="salon-form" class="card form-grid" style="margin-bottom: 16px" novalidate @submit.prevent="submit">
        <h2>{{ editing ? `Edycja: ${editing.name}` : 'Nowy salon' }}</h2>
        <div class="form-grid two">
            <div class="field"><label for="s-name">Nazwa</label><input id="s-name" v-model="form.name" type="text" maxlength="80" :aria-invalid="form.errors.name ? 'true' : undefined" /><p v-if="form.errors.name" class="error">{{ form.errors.name }}</p></div>
            <div class="field"><label for="s-phone">Telefon</label><input id="s-phone" v-model="form.phone" type="tel" inputmode="tel" :aria-invalid="form.errors.phone ? 'true' : undefined" /><p v-if="form.errors.phone" class="error">{{ form.errors.phone }}</p></div>
            <div class="field"><label for="s-street">Ulica i numer</label><input id="s-street" v-model="form.street" type="text" maxlength="120" :aria-invalid="form.errors.street ? 'true' : undefined" /><p v-if="form.errors.street" class="error">{{ form.errors.street }}</p></div>
            <div class="field"><label for="s-city">Miasto</label><input id="s-city" v-model="form.city" type="text" maxlength="60" :aria-invalid="form.errors.city ? 'true' : undefined" /><p v-if="form.errors.city" class="error">{{ form.errors.city }}</p></div>
        </div>
        <fieldset class="hours-edit">
            <legend>Godziny otwarcia</legend>
            <p class="hint">Co {{ gridMinutes }} minut. Zmiana nie przesuwa już umówionych wizyt.</p>
            <div v-for="d in days" :key="d" class="hours-row">
                <span class="hours-day" :id="`day-${d}`">{{ dayNames[d] }}</span>
                <label class="check" style="padding-top: 0"><input v-model="form.hours[d]!.closed" type="checkbox" /><span>Zamknięte<span class="sr-only">: {{ dayNames[d] }}</span></span></label>
                <template v-if="!form.hours[d]!.closed">
                    <label class="sr-only" :for="`o-${d}`">Otwarcie: {{ dayNames[d] }}</label>
                    <input :id="`o-${d}`" v-model="form.hours[d]!.open" :step="gridMinutes * 60" type="time" />
                    <span aria-hidden="true">–</span>
                    <label class="sr-only" :for="`c-${d}`">Zamknięcie: {{ dayNames[d] }}</label>
                    <input :id="`c-${d}`" v-model="form.hours[d]!.close" :step="gridMinutes * 60" type="time" />
                </template>
                <p v-if="hourError(d)" class="error hours-error">{{ dayNames[d] }}: {{ hourError(d) }}</p>
            </div>
            <p v-if="form.errors.hours" class="error" role="alert">{{ form.errors.hours }}</p>
        </fieldset>
        <div class="toolbar">
            <button type="submit" class="btn btn-primary" :disabled="form.processing">{{ editing ? 'Zapisz zmiany' : 'Dodaj salon' }}</button>
            <button type="button" class="btn btn-quiet" @click="close">Anuluj</button>
        </div>
    </form>

    <div class="grid two">
        <section v-for="s in salons" :key="s.id" class="card" :class="{ inactive: s.closed }" :aria-labelledby="`salon-${s.id}`">
            <div class="card-head">
                <h2 :id="`salon-${s.id}`">{{ s.name }}</h2>
                <div class="row-actions">
                    <button v-if="s.canEdit" type="button" class="btn btn-small" @click="show(s)">Edytuj<span class="sr-only">: {{ s.name }}</span></button>
                    <RemoveButton v-if="s.removal" :removal="s.removal" :name="s.name" />
                    <button v-if="s.canReopen" type="button" class="btn btn-small" @click="router.post(`/salony/${s.id}/otworz`, {}, { preserveScroll: true })">Otwórz ponownie<span class="sr-only">: {{ s.name }}</span></button>
                    <Hint v-if="s.canReopen" :text="hints.reopenSalon" :about="`Otwórz ponownie: ${s.name}`" />
                </div>
            </div>
            <p v-if="s.closed" class="badge">zamknięty: historia i raporty zostają</p>
            <p class="muted">{{ s.street }}, {{ s.city }} · {{ s.phone }} · {{ s.staff }} osób w zespole</p>
            <dl class="facts" style="font-size: 14px">
                <template v-for="d in days" :key="d">
                    <dt><abbr :title="dayNames[d]">{{ shortDays[d] }}</abbr></dt>
                    <dd class="num">{{ s.hours[d] ? `${s.hours[d]![0]}–${s.hours[d]![1]}` : 'zamknięte' }}</dd>
                </template>
            </dl>
            <p style="margin-top: 12px"><Link :href="`/kalendarz?salon=${s.id}`">Kalendarz</Link> · <Link :href="`/magazyn?salon=${s.id}`">Magazyn</Link> · <Link :href="`/uslugi?salon=${s.id}`">Usługi</Link></p>
        </section>
    </div>
</template>
