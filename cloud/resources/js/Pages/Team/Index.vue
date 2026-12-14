<script setup lang="ts">
import { nextTick, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { Option, Removal, Role } from '@/types';
import RemoveButton from '@/Components/RemoveButton.vue';
import Hint from '@/Components/Hint.vue';
import { hints } from '@/hints';

defineOptions({ layout: AppLayout });

interface Person {
    id: number; name: string; email: string; phone: string | null; role: Role; roleLabel: string;
    salonId: number | null; salon: string; active: boolean; demo: boolean; self: boolean; canEdit: boolean; removal: Removal | null;
    reactivation: { blocked: string | null } | null;
}

const props = defineProps<{
    people: Person[];
    salons: Option[];
    roles: { value: Role; label: string }[];
    usage: { used: number; limit: number } | null;
    canAdd: boolean;
    limitMessage: string | null;
}>();

const defaultRole: Role = props.roles.find((r) => r.value === 'stylist')?.value ?? props.roles[0]?.value ?? 'stylist';
const blank = () => ({ name: '', email: '', phone: '', role: defaultRole, salon_id: (props.salons[0]?.id ?? null) as number | null, is_active: true });

// One form for adding and editing; editing === null means "new person".
const open = ref(false);
const editing = ref<Person | null>(null);
const form = useForm(blank());

async function startAdd(): Promise<void> {
    editing.value = null;
    form.defaults(blank());
    form.reset();
    form.clearErrors();
    open.value = true;
    await nextTick();
    document.getElementById('t-name')?.focus();
}

async function startEdit(p: Person): Promise<void> {
    editing.value = p;
    form.defaults({ name: p.name, email: p.email, phone: p.phone ?? '', role: p.role, salon_id: p.salonId, is_active: p.active });
    form.reset();
    form.clearErrors();
    open.value = true;
    await nextTick();
    document.getElementById('person-form')?.scrollIntoView({ block: 'start' });
    document.getElementById('t-name')?.focus();
}

function close(): void {
    open.value = false;
    editing.value = null;
}

function reactivate(p: Person): void {
    router.post(`/zespol/${p.id}/wlacz`, {}, { preserveScroll: true });
}

function submit(): void {
    const options = { preserveScroll: true, onSuccess: close };
    if (editing.value) form.put(`/zespol/${editing.value.id}`, options);
    else form.post('/zespol', options);
}
</script>

<template>
    <Head title="Zespół" />
    <PageHeader title="Zespół" :lead="usage ? `${usage.used} z ${usage.limit} aktywnych kont w planie` : `${people.length} kont`">
        <template v-if="usage" #lead-hint><Hint :text="hints.seats" about="limit kont w planie" /></template>
        <button v-if="canAdd" type="button" class="btn btn-primary" @click="startAdd">Dodaj osobę</button>
        <Link v-else-if="usage" href="/abonament" class="btn">Limit planu: zobacz abonament</Link>
    </PageHeader>
    <p v-if="limitMessage" class="flash flash-error">{{ limitMessage }}</p>

    <form v-if="open" id="person-form" class="card form-grid" style="margin-bottom: 16px" novalidate @submit.prevent="submit">
        <h2>{{ editing ? `Edycja: ${editing.name}` : 'Nowa osoba' }}</h2>
        <p v-if="!editing" class="muted" style="font-size: 14px">Konto dostaje losowe hasło; w prawdziwej instalacji osoba ustawia własne z linku w e-mailu.</p>
        <p v-if="editing?.demo" class="muted" style="font-size: 14px">To konto logowania demo: e-mail, rola i salon zostają bez zmian, żeby każdy mógł się nim zalogować.</p>
        <div class="form-grid two">
            <div class="field"><label for="t-name">Imię i nazwisko</label><input id="t-name" v-model="form.name" type="text" maxlength="100" autocomplete="off" :aria-invalid="form.errors.name ? 'true' : undefined" /><p v-if="form.errors.name" class="error">{{ form.errors.name }}</p></div>
            <div class="field"><label for="t-email">E-mail</label><input id="t-email" v-model="form.email" type="email" autocomplete="off" :readonly="editing?.demo" :aria-invalid="form.errors.email ? 'true' : undefined" /><p v-if="form.errors.email" class="error">{{ form.errors.email }}</p></div>
            <div class="field"><label for="t-phone">Telefon (opcjonalnie)</label><input id="t-phone" v-model="form.phone" type="tel" inputmode="tel" autocomplete="off" :aria-invalid="form.errors.phone ? 'true' : undefined" /><p v-if="form.errors.phone" class="error">{{ form.errors.phone }}</p></div>
            <div class="field">
                <label for="t-role">Rola</label>
                <select id="t-role" v-model="form.role" :disabled="editing?.demo" :aria-invalid="form.errors.role ? 'true' : undefined"><option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option></select>
                <p v-if="form.errors.role" class="error">{{ form.errors.role }}</p>
            </div>
            <div v-if="form.role !== 'owner'" class="field">
                <label for="t-salon">Salon</label>
                <select id="t-salon" v-model="form.salon_id" :disabled="editing?.demo" :aria-invalid="form.errors.salon_id ? 'true' : undefined"><option v-for="s in salons" :key="s.id" :value="s.id">{{ s.name }}</option></select>
                <p v-if="form.errors.salon_id" class="error">{{ form.errors.salon_id }}</p>
            </div>
        </div>
        <label v-if="editing && !editing.self && !editing.demo" class="check">
            <input v-model="form.is_active" type="checkbox" />
            <span>Konto aktywne <span class="muted">(wyłączona osoba nie loguje się i nie przyjmuje wizyt; jej historia zostaje)</span></span>
        </label>
        <p v-if="form.errors.is_active" class="error" role="alert">{{ form.errors.is_active }}</p>
        <div class="toolbar">
            <button type="submit" class="btn btn-primary" :disabled="form.processing">{{ editing ? 'Zapisz zmiany' : 'Dodaj' }}</button>
            <button type="button" class="btn btn-quiet" @click="close">Anuluj</button>
        </div>
    </form>

    <p class="muted" style="margin: 0 0 12px">
        <strong>Usuń</strong> usuwa osobę bez historii wizyt. <strong>Wyłącz konto</strong> blokuje logowanie i nowe wizyty,
        ale zostawia jej dawne wizyty, raporty i prowizje, nie zajmuje miejsca w planie i można je znowu włączyć.
    </p>

    <div class="card table-wrap" style="padding: 0">
        <table class="stack">
            <caption class="sr-only">Zespół</caption>
            <thead><tr><th scope="col">Osoba</th><th scope="col">Rola</th><th scope="col">Salon</th><th scope="col">Konto</th><th scope="col"><span class="sr-only">Akcja</span></th></tr></thead>
            <tbody>
                <tr v-for="p in people" :key="p.id" :class="{ inactive: !p.active }">
                    <td data-label="Osoba"><span>{{ p.name }}<br /><span class="muted">{{ p.email }}<template v-if="p.phone"> · {{ p.phone }}</template></span></span></td>
                    <td data-label="Rola">{{ p.roleLabel }}</td>
                    <td data-label="Salon">{{ p.salon }}</td>
                    <td data-label="Konto">
                        <span class="account-status">
                            <span v-if="p.active">aktywne</span>
                            <span v-else class="badge badge-off">wyłączone</span>
                            <template v-if="p.demo"> · demo</template>
                        </span>
                    </td>
                    <td>
                        <div class="row-actions">
                            <button v-if="p.canEdit" type="button" class="btn btn-small" @click="startEdit(p)">Edytuj<span class="sr-only">: {{ p.name }}</span></button>
                            <span v-if="p.reactivation" class="remove">
                                <button type="button" class="btn btn-small" :disabled="p.reactivation.blocked !== null" :aria-describedby="p.reactivation.blocked ? `on-${p.id}` : undefined" @click="reactivate(p)">
                                    Włącz konto<span class="sr-only">: {{ p.name }}</span>
                                </button>
                                <Hint :text="hints.reactivate" :about="`Włącz konto: ${p.name}`" />
                                <span v-if="p.reactivation.blocked" :id="`on-${p.id}`" class="disabled-reason">{{ p.reactivation.blocked }}</span>
                            </span>
                            <RemoveButton v-if="p.removal" :removal="p.removal" :name="p.name" />
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<style scoped>
/* Keeps "aktywne · demo" together in the stacked mobile table. */
.account-status { white-space: nowrap; }
</style>
