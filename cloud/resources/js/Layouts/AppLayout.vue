<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import FlashMessages from '@/Components/FlashMessages.vue';

const page = usePage();
const auth = computed(() => page.props.auth);
const menuOpen = ref(false);
const path = computed(() => page.url.split('?')[0] ?? '/');

function isCurrent(href: string): boolean {
    return href === '/' ? path.value === '/' : path.value.startsWith(href);
}

watch(path, () => (menuOpen.value = false));

function logout(): void {
    router.post('/wyloguj');
}
</script>

<template>
    <a class="skip" href="#tresc">Przejdź do treści</a>
    <div class="shell">
        <div>
            <p v-if="page.props.demo" class="demo-banner" role="note">
                <strong>Demo.</strong> Sieć i klienci są zmyśleni, SMS-y i płatności działają w trybie testowym.
                Dane wracają do stanu początkowego codziennie o 3:00.
            </p>
            <header class="topbar">
                <button
                    type="button"
                    class="btn btn-quiet menu-button"
                    :aria-expanded="menuOpen"
                    aria-controls="nawigacja"
                    @click="menuOpen = !menuOpen"
                >
                    {{ menuOpen ? 'Zamknij' : 'Menu' }}
                </button>
                <Link href="/" class="brand">Lumi Cloud <small v-if="auth">{{ auth.tenant.name }}</small></Link>
                <span class="spacer" />
                <div v-if="auth" class="user-chip">
                    <strong>{{ auth.user.name }}</strong>
                    {{ auth.user.roleLabel }}<template v-if="auth.user.salon"> · {{ auth.user.salon }}</template>
                </div>
                <Link v-if="auth" href="/powiadomienia" class="bell" :aria-label="`Powiadomienia, nieprzeczytane: ${auth.unreadNotifications}`">
                    <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6">
                        <path d="M6 16V11a6 6 0 1 1 12 0v5l1.5 2h-15L6 16Z" />
                        <path d="M10 20a2 2 0 0 0 4 0" />
                    </svg>
                    <span v-if="auth.unreadNotifications > 0" class="count" aria-hidden="true">{{ auth.unreadNotifications }}</span>
                </Link>
            </header>
        </div>
        <div class="layout">
            <nav id="nawigacja" class="nav" :data-open="menuOpen" aria-label="Główna">
                <ul>
                    <li v-for="item in page.props.nav" :key="item.href">
                        <Link :href="item.href" :aria-current="isCurrent(item.href) ? 'page' : undefined">{{ item.label }}</Link>
                    </li>
                </ul>
                <div v-if="auth" class="nav-foot">
                    <p>{{ auth.user.name }}<br />{{ auth.user.roleLabel }} · plan {{ auth.tenant.plan }}</p>
                    <button type="button" class="btn btn-small" @click="logout">Wyloguj</button>
                </div>
            </nav>
            <main id="tresc" class="main" tabindex="-1">
                <FlashMessages />
                <slot />
            </main>
        </div>
    </div>
</template>
