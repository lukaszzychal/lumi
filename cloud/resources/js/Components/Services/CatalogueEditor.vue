<script setup lang="ts">
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { useDrafts } from '@/useDrafts';
import type { CatalogueEntry } from './types';

const props = defineProps<{ catalogue: CatalogueEntry[]; categories: string[] }>();

const drafts = useDrafts(() => props.catalogue, (s) => ({ name: s.name, category: s.category }));
const errors = reactive<Record<number, string>>({});

function save(entry: CatalogueEntry, archived: boolean): void {
    if (archived && !entry.archived && !window.confirm(`Przenieść „${entry.name}” do archiwum? Nie da się jej już umówić w żadnym salonie; historia wizyt zostaje.`)) return;
    delete errors[entry.id];
    router.put(`/uslugi/katalog/${entry.id}`, { ...drafts[entry.id], archived }, {
        preserveScroll: true,
        onError: (e) => (errors[entry.id] = Object.values(e).join(' ')),
    });
}
</script>

<template>
    <section class="card" style="margin-top: 24px" aria-labelledby="h-catalogue">
        <h2 id="h-catalogue">Katalog sieci</h2>
        <p class="muted" style="font-size: 14px">Nazwa i kategoria są wspólne dla wszystkich salonów. Usługa w archiwum znika z umawiania wizyt, ale zostaje w historii i raportach.</p>
        <div class="table-wrap">
            <table class="stack">
                <caption class="sr-only">Katalog usług sieci</caption>
                <thead><tr><th scope="col">Nazwa</th><th scope="col">Kategoria</th><th scope="col">Stan</th><th scope="col"><span class="sr-only">Akcje</span></th></tr></thead>
                <tbody>
                    <tr v-for="s in catalogue" :key="s.id">
                        <template v-if="drafts[s.id]">
                            <td data-label="Nazwa"><label class="sr-only" :for="`cn-${s.id}`">Nazwa: {{ s.name }}</label><input :id="`cn-${s.id}`" v-model="drafts[s.id]!.name" type="text" maxlength="80" /></td>
                            <td data-label="Kategoria"><label class="sr-only" :for="`cc-${s.id}`">Kategoria: {{ s.name }}</label><input :id="`cc-${s.id}`" v-model="drafts[s.id]!.category" type="text" maxlength="40" list="categories-all" /></td>
                        </template>
                        <td data-label="Stan">{{ s.archived ? 'w archiwum' : 'w ofercie' }}</td>
                        <td>
                            <div class="toolbar">
                                <button type="button" class="btn btn-small" @click="save(s, s.archived)">Zapisz<span class="sr-only">: {{ s.name }}</span></button>
                                <button v-if="!s.archived" type="button" class="btn btn-small btn-danger" @click="save(s, true)">Do archiwum<span class="sr-only">: {{ s.name }}</span></button>
                                <button v-else type="button" class="btn btn-small" @click="save(s, false)">Przywróć<span class="sr-only">: {{ s.name }}</span></button>
                            </div>
                            <p v-if="errors[s.id]" class="error" role="alert">{{ errors[s.id] }}</p>
                        </td>
                    </tr>
                </tbody>
            </table>
            <datalist id="categories-all"><option v-for="c in categories" :key="c" :value="c" /></datalist>
        </div>
    </section>
</template>
