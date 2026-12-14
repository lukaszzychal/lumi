<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const flash = computed(() => page.props.flash);
</script>

<template>
    <div role="status" aria-live="polite">
        <p v-if="flash.success" class="flash flash-success">{{ flash.success }}</p>
    </div>
    <div role="alert">
        <p v-if="flash.error" class="flash flash-error">{{ flash.error }}</p>
    </div>
</template>
