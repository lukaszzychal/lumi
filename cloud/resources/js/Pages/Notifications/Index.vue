<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';

defineOptions({ layout: AppLayout });

function deleteRead(): void {
    if (window.confirm('Usunąć wszystkie przeczytane powiadomienia?')) router.delete('/powiadomienia/przeczytane', { preserveScroll: true });
}

defineProps<{ notifications: { id: string; text: string; url: string | null; read: boolean; at: string | null }[] }>();
</script>

<template>
    <Head title="Powiadomienia" />
    <PageHeader title="Powiadomienia">
        <button v-if="notifications.some((n) => !n.read)" type="button" class="btn" @click="router.post('/powiadomienia/przeczytane', {}, { preserveScroll: true })">Oznacz wszystkie jako przeczytane</button>
        <button v-if="notifications.some((n) => n.read)" type="button" class="btn btn-danger" @click="deleteRead">Usuń przeczytane</button>
    </PageHeader>
    <ul v-if="notifications.length" class="visit-list">
        <li v-for="n in notifications" :key="n.id" class="card" style="padding: 12px">
            <p style="margin: 0"><span v-if="!n.read" class="badge badge-booked" style="margin-right: 6px">nowe</span>{{ n.text }}</p>
            <p class="muted" style="margin: 4px 0 0; font-size: 13px">{{ n.at }} <template v-if="n.url">· <Link :href="n.url">Otwórz</Link></template></p>
        </li>
    </ul>
    <p v-else class="empty">Brak powiadomień.</p>
</template>
