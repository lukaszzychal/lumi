<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    plan: string;
    trialEndsAt: string | null;
    subscription: { status: string; endsAt: string | null } | null;
    usage: Record<'salons' | 'staff' | 'sms', { used: number; limit: number }>;
    plans: { value: string; label: string; price: string; limits: { salons: number; staff: number; smsPerMonth: number }; canCheckout: boolean; blockedBecause: string | null }[];
    sandbox: { ready: boolean; state: string; message: string; adminNote: string | null };
    hasCustomer: boolean;
    hasActiveSubscription: boolean;
}>();

const usageLabels = { salons: 'Salony', staff: 'Konta w zespole', sms: 'SMS w tym miesiącu' } as const;
const trial = props.trialEndsAt ? new Date(props.trialEndsAt).toLocaleDateString('pl-PL') : null;

function checkout(plan: string): void {
    router.post('/abonament/checkout', { plan });
}
</script>

<template>
    <Head title="Abonament" />
    <PageHeader title="Abonament" :lead="trial ? `Okres próbny do ${trial}` : undefined" />

    <div class="card billing-intro">
        <p>Płatności w tym demo działają w trybie testowym Stripe: nic nie jest pobierane z prawdziwej karty. Poniżej widać Twój plan, jego limity i ile z nich już wykorzystujesz.</p>
        <p style="margin-bottom: 0">{{ sandbox.message }}</p>
        <p v-if="sandbox.adminNote" class="admin-note">{{ sandbox.adminNote }}</p>
    </div>

    <section class="card" aria-labelledby="h-usage">
        <h2 id="h-usage">Wykorzystanie planu</h2>
        <div class="table-wrap">
            <table class="stack">
                <thead><tr><th scope="col">Limit</th><th scope="col" class="num">Wykorzystane</th><th scope="col">Stopień</th></tr></thead>
                <tbody>
                    <tr v-for="(row, key) in usage" :key="key">
                        <td data-label="Limit">{{ usageLabels[key] }}</td>
                        <td data-label="Wykorzystane" class="num">{{ row.used }} z {{ row.limit }}</td>
                        <td data-label="Stopień"><span class="meter" aria-hidden="true"><span :style="{ width: `${Math.min(100, Math.round((row.used * 100) / row.limit))}%` }"></span></span></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-if="subscription" class="muted" style="margin-top: 12px">Subskrypcja testowa w Stripe: {{ subscription.status === 'active' ? 'aktywna' : subscription.status === 'trialing' ? 'okres próbny' : subscription.status === 'canceled' ? 'anulowana' : subscription.status }}</p>
    </section>

    <section class="card" aria-labelledby="h-plans">
        <h2 id="h-plans">Plany</h2>
        <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr))">
            <article v-for="p in plans" :key="p.value" class="kpi" :aria-current="p.value === plan ? 'true' : undefined" :style="p.value === plan ? 'outline: 2px solid var(--accent)' : ''">
                <h3>{{ p.label }}</h3>
                <p class="value num">{{ p.price }}<span class="sub"> / mies. netto</span></p>
                <ul style="padding-left: 18px; margin: 8px 0 12px; font-size: 14px">
                    <li>do {{ p.limits.salons }} {{ p.limits.salons === 1 ? 'salonu' : 'salonów' }}</li>
                    <li>do {{ p.limits.staff }} kont w zespole</li>
                    <li>{{ p.limits.smsPerMonth }} SMS miesięcznie</li>
                </ul>
                <template v-if="p.value === plan">
                    <p class="label">Twój plan</p>
                    <button v-if="p.canCheckout && !hasActiveSubscription" type="button" class="btn btn-small" @click="checkout(p.value)">Opłać ten plan<span class="sr-only">: {{ p.label }}</span></button>
                </template>
                <p v-else-if="p.canCheckout && p.blockedBecause" class="muted" style="font-size: 14px; margin: 0">{{ p.blockedBecause }}</p>
                <button v-else-if="p.canCheckout" type="button" class="btn btn-small" @click="checkout(p.value)">Wybierz ten plan<span class="sr-only">: {{ p.label }}</span></button>
            </article>
        </div>
        <p v-if="sandbox.ready" class="muted" style="margin-top: 12px; font-size: 14px">Na testowej stronie płatności wpisz kartę 4242 4242 4242 4242, dowolną przyszłą datę i dowolny CVC.</p>
        <button v-if="sandbox.ready && hasCustomer" type="button" class="btn" @click="router.post('/abonament/portal')">Faktury i karta (portal Stripe)</button>
    </section>
</template>
