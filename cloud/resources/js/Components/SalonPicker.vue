<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import type { Option } from '@/types';

/** Changing the salon reloads the page with ?salon=; shown only when there is more than one to choose. */
const props = defineProps<{ salons: Option[]; current: number; path: string; extra?: Record<string, string> }>();

function change(event: Event): void {
    const id = (event.target as HTMLSelectElement).value;
    router.get(props.path, { ...props.extra, salon: id }, { preserveScroll: true });
}
</script>

<template>
    <div v-if="salons.length > 1" class="field" style="min-width: 200px">
        <label for="salon-picker" class="sr-only">Salon</label>
        <select id="salon-picker" :value="current" @change="change">
            <option v-for="s in salons" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>
    </div>
</template>
