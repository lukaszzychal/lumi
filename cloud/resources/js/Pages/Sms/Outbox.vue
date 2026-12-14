<script setup lang="ts">
import Hint from '@/Components/Hint.vue';
import { hints } from '@/hints';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pager from '@/Components/Pager.vue';
import type { Paginated } from '@/types';

defineOptions({ layout: AppLayout });

defineProps<{
    messages: Paginated<{ id: number; to: string; body: string; parts: number; status: string; statusLabel: string; gateway: string; salon: string | null; at: string }>;
    gateway: string;
    usage: { used: number; limit: number } | null;
}>();

</script>

<template>
    <Head title="Skrzynka SMS (demo)" />
    <PageHeader title="Skrzynka SMS (demo)" :lead="usage ? `W tym miesiącu ${usage.used} z ${usage.limit} części SMS w planie` : undefined">
        <template v-if="usage" #lead-hint><Hint :text="hints.smsUsage" about="limit SMS w planie" /></template>
    </PageHeader>
    <p class="card muted" style="margin-bottom: 16px; font-size: 14px">
        Przypomnienia o wizytach wychodzą dzień wcześniej, raz na wizytę. Bramka: <strong>{{ gateway === 'sandbox' ? 'sandbox' : gateway }}</strong>:
        wiadomości trafiają tylko tutaj, nikt ich nie dostaje. Numery są częściowo ukryte.
    </p>
    <div v-if="messages.data.length" class="card table-wrap" style="padding: 0">
        <table class="stack">
            <thead><tr><th scope="col">Kiedy</th><th scope="col">Do</th><th scope="col">Treść</th><th scope="col">Status</th></tr></thead>
            <tbody>
                <tr v-for="m in messages.data" :key="m.id">
                    <td data-label="Kiedy" class="num">{{ m.at }}<br /><span class="muted">{{ m.salon }}</span></td>
                    <td data-label="Do" class="num">{{ m.to }}</td>
                    <td data-label="Treść">{{ m.body }} <span class="muted">({{ m.parts }} cz.)</span></td>
                    <td data-label="Status"><StatusBadge :status="m.status" :label="m.statusLabel" /></td>
                </tr>
            </tbody>
        </table>
    </div>
    <p v-else class="empty">Skrzynka jest pusta.</p>
    <Pager :links="messages.links" />
</template>
