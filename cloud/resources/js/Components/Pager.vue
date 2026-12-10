<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{ links: { url: string | null; label: string; active: boolean }[] }>();

function label(raw: string): string {
    return raw.replace('&laquo; Previous', 'Poprzednia').replace('Next &raquo;', 'Następna').replace(/&[a-z]+;/g, '').trim();
}
</script>

<template>
    <nav v-if="links.length > 3" class="pager" aria-label="Strony">
        <template v-for="link in links" :key="link.label">
            <Link v-if="link.url && !link.active" :href="link.url" preserve-scroll>{{ label(link.label) }}</Link>
            <span v-else :aria-current="link.active ? 'page' : undefined" :aria-disabled="!link.url ? 'true' : undefined">{{ label(link.label) }}</span>
        </template>
    </nav>
</template>
