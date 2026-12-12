<script setup lang="ts">
import { reactive } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import RemoveButton from '@/Components/RemoveButton.vue';
import { useDrafts } from '@/useDrafts';
import type { CategoryRow } from './types';

/** Owner: rename, add and remove (when empty) the chain's service categories. */
const props = defineProps<{ categories: CategoryRow[] }>();

const drafts = useDrafts(() => props.categories, (c) => ({ name: c.name }));
const errors = reactive<Record<number, string>>({});
const add = useForm({ name: '' });

function rename(c: CategoryRow): void {
    delete errors[c.id];
    router.put(`/uslugi/kategorie/${c.id}`, drafts[c.id] ?? {}, { preserveScroll: true, onError: (e) => (errors[c.id] = Object.values(e).join(' ')) });
}

function create(): void {
    add.post('/uslugi/kategorie', { preserveScroll: true, onSuccess: () => add.reset() });
}
</script>

<template>
    <section class="card" style="margin-top: 24px" aria-labelledby="h-categories">
        <h2 id="h-categories">Kategorie usług</h2>
        <p class="muted" style="font-size: 14px">Nowa nazwa obowiązuje od razu we wszystkich usługach. Usunąć można tylko pustą kategorię.</p>
        <div class="table-wrap">
            <table class="stack">
                <caption class="sr-only">Kategorie usług</caption>
                <thead><tr><th scope="col">Nazwa</th><th scope="col" class="num">Usług</th><th scope="col"><span class="sr-only">Akcje</span></th></tr></thead>
                <tbody>
                    <tr v-for="c in categories" :key="c.id">
                        <td data-label="Nazwa"><label class="sr-only" :for="`cat-${c.id}`">Nazwa kategorii: {{ c.name }}</label><input v-if="drafts[c.id]" :id="`cat-${c.id}`" v-model="drafts[c.id]!.name" type="text" maxlength="40" /></td>
                        <td data-label="Usług" class="num">{{ c.services }}</td>
                        <td>
                            <div class="row-actions">
                                <button type="button" class="btn btn-small" @click="rename(c)">Zapisz<span class="sr-only">: {{ c.name }}</span></button>
                                <RemoveButton :removal="c.removal" :name="c.name" />
                            </div>
                            <p v-if="errors[c.id]" class="error" role="alert">{{ errors[c.id] }}</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <form class="row-actions" style="margin-top: 12px; align-items: flex-end" novalidate @submit.prevent="create">
            <div class="field">
                <label for="cat-new">Nowa kategoria</label>
                <input id="cat-new" v-model="add.name" type="text" maxlength="40" :aria-invalid="add.errors.name ? 'true' : undefined" />
                <p v-if="add.errors.name" class="error">{{ add.errors.name }}</p>
            </div>
            <button type="submit" class="btn" :disabled="add.processing">Dodaj kategorię</button>
        </form>
    </section>
</template>
