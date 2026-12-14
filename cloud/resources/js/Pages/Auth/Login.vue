<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import FlashMessages from '@/Components/FlashMessages.vue';
import SunArc from '@/Components/SunArc.vue';

const props = defineProps<{
    demoPersonas: { key: string; label: string; hint: string; email: string }[];
    demoPassword: string | null;
    signedInAs: string | null;
    guide: { url: string; who: string; does: string; email: string }[];
}>();

const page = usePage();
const form = useForm({ email: '', password: '', remember: false });
const entering = ref<string | null>(null);

function submit(): void {
    form.post('/logowanie', { onFinish: () => form.reset('password') });
}

function demo(key: string): void {
    entering.value = key;
    router.post(`/demo/${key}`, {}, { onFinish: () => (entering.value = null) });
}
</script>

<template>
    <Head title="Logowanie" />
    <p v-if="page.props.demo" class="demo-banner" role="note">
        <strong>Demo.</strong> Sieć, ludzie i klienci są zmyśleni. Dane wracają do stanu początkowego codziennie o 3:00.
    </p>
    <main class="login" id="tresc">
        <div class="login-box">
            <section aria-labelledby="h-login" class="stack-md">
                <p class="label"><SunArc :hour="9" /> Lumi Cloud</p>
                <h1 id="h-login">System dla sieci salonów</h1>
                <p class="muted">Kalendarz każdego salonu, klienci, magazyn z historią ruchów, raporty i przypomnienia SMS w jednym miejscu.</p>
                <FlashMessages />
                <p v-if="props.signedInAs" class="flash flash-info" role="status">Jesteś zalogowana(-y) jako {{ props.signedInAs }}. Wybór konta poniżej najpierw Cię wyloguje.</p>
                <form class="form-grid card" novalidate @submit.prevent="submit">
                    <div class="field">
                        <label for="email">E-mail</label>
                        <input id="email" v-model="form.email" type="email" autocomplete="username" required :aria-invalid="form.errors.email ? 'true' : undefined" :aria-describedby="form.errors.email ? 'email-error' : undefined" />
                        <p v-if="form.errors.email" id="email-error" class="error">{{ form.errors.email }}</p>
                    </div>
                    <div class="field">
                        <label for="password">Hasło</label>
                        <input id="password" v-model="form.password" type="password" autocomplete="current-password" required :aria-invalid="form.errors.password ? 'true' : undefined" :aria-describedby="form.errors.password ? 'password-error' : undefined" />
                        <p v-if="form.errors.password" id="password-error" class="error">{{ form.errors.password }}</p>
                    </div>
                    <label class="check"><input v-model="form.remember" type="checkbox" /> Zapamiętaj mnie na tym urządzeniu</label>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">Zaloguj</button>
                </form>
            </section>
            <section v-if="props.demoPersonas.length" aria-labelledby="h-demo" class="stack-md">
                <h2 id="h-demo">Wejdź jako</h2>
                <p class="muted">Cztery konta demo sieci „Studio Lumi”, każde z innymi uprawnieniami. Jedno kliknięcie loguje; możesz też wpisać dane w formularz.</p>
                <ul class="stack-sm" style="list-style: none; padding: 0; margin: 0">
                    <li v-for="p in props.demoPersonas" :key="p.key">
                        <button type="button" class="persona" :disabled="entering !== null" :aria-busy="entering === p.key" @click="demo(p.key)">
                            <strong>{{ p.label }}</strong>
                            <span>{{ p.hint }}</span>
                        </button>
                    </li>
                </ul>
                <div class="card stack-sm credentials">
                    <h3 id="h-guide">Kto czego używa</h3>
                    <ul class="guide" aria-labelledby="h-guide">
                        <li v-for="g in props.guide" :key="g.email">
                            <p>
                                <strong>{{ g.who }}</strong> ·
                                <button v-if="g.url === '/admin' && props.signedInAs" type="button" class="link-button" @click="router.post('/wyloguj', { dalej: 'panel' })">wyloguj i otwórz /admin</button>
                                <a v-else :href="g.url">{{ g.url }}</a>
                            </p>
                            <p class="muted">{{ g.does }}</p>
                            <p>E-mail: <code>{{ g.email }}</code></p>
                        </li>
                    </ul>
                    <p>Hasło do wszystkich kont demo: <code>{{ props.demoPassword }}</code></p>
                    <p class="muted">Lumi Cloud (etap A5) to system dla sieci salonów. Pozostałe etapy Studio Lumi to strona salonu (A1), rezerwacje online (A2) i sklep z kosmetykami (A3); tu ta sama marka działa jako sieć kilku salonów.</p>
                </div>
            </section>
        </div>
    </main>
</template>
