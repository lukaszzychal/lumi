<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import type { Removal } from '@/types';
import Hint from '@/Components/Hint.vue';
import { hints, removeHints } from '@/hints';

/** Delete-or-archive button of a list row. The server decides which; the label and note say it up front. */
const props = defineProps<{ removal: Removal; name: string }>();
const busy = ref(false);

function remove(): void {
    if (!window.confirm(props.removal.confirm)) return;
    busy.value = true;
    router.delete(props.removal.url, { preserveScroll: true, onFinish: () => (busy.value = false) });
}
</script>

<template>
    <span class="remove">
        <button type="button" class="btn btn-small btn-danger" :disabled="busy || removal.blocked !== null" :aria-describedby="removal.blocked || removal.note ? `rm-${removal.url}` : undefined" @click="remove">
            {{ removal.label }}<span class="sr-only">: {{ name }}</span>
        </button>
        <Hint v-if="removal.blocked || removeHints[removal.label]" :text="removal.blocked ? hints.demoBlocked : removeHints[removal.label] ?? ''" :about="`${removal.label}: ${name}`" />
        <span v-if="removal.blocked || removal.note" :id="`rm-${removal.url}`" class="disabled-reason">{{ removal.blocked ?? removal.note }}</span>
    </span>
</template>
