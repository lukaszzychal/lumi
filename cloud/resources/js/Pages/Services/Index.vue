<script setup lang="ts">
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SalonPicker from '@/Components/SalonPicker.vue';
import type { Option } from '@/types';
import type { CatalogueEntry, CatalogueOption, CategoryRow, Offer } from '@/Components/Services/types';
import AddServiceForm from '@/Components/Services/AddServiceForm.vue';
import CatalogueEditor from '@/Components/Services/CatalogueEditor.vue';
import CategoryList from '@/Components/Services/CategoryList.vue';
import OfferTable from '@/Components/Services/OfferTable.vue';

defineOptions({ layout: AppLayout });

defineProps<{
    salon: Option;
    salons: Option[];
    offers: Offer[];
    archivedOffers: CatalogueOption[];
    addable: CatalogueOption[];
    categories: string[];
    catalogue: CatalogueEntry[] | null;
    categoryList: CategoryRow[] | null;
    canAdd: boolean;
}>();

const adding = ref(false);
</script>

<template>
    <Head title="Usługi i ceny" />
    <PageHeader title="Usługi i ceny" :lead="`${salon.name}: cena i czas obowiązują w tym salonie`">
        <SalonPicker :salons="salons" :current="salon.id" path="/uslugi" />
        <button v-if="canAdd" type="button" class="btn btn-primary" :aria-expanded="adding" aria-controls="new-service" @click="adding = !adding">Dodaj usługę</button>
    </PageHeader>

    <AddServiceForm v-if="adding" :salon="salon" :addable="addable" :categories="categories" @close="adding = false" />
    <OfferTable :salon="salon" :offers="offers" />
    <p v-if="archivedOffers.length" class="muted" style="margin-top: 12px; font-size: 14px">
        W archiwum (zostają w historii wizyt i raportach): {{ archivedOffers.map((o) => o.name).join(', ') }}.
    </p>
    <CatalogueEditor v-if="catalogue" :catalogue="catalogue" :categories="categories" />
    <CategoryList v-if="categoryList" :categories="categoryList" />
</template>
