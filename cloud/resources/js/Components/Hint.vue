<script setup lang="ts">
import { onBeforeUnmount, ref, useId, watch } from 'vue';

/**
 * Toggletip: a small "?" button that shows a short explanation on click or tap (not on hover, so it works
 * by touch and keyboard). Esc or a click outside closes it. The text is announced when it opens.
 */
defineProps<{ text: string; about: string }>();
const open = ref(false);
// The text opens towards the side with more room and is never wider than that room, so it never makes the
// page scroll sideways on a narrow phone.
const alignEnd = ref(false);
const maxWidth = ref(280);
const id = useId();
const root = ref<HTMLElement | null>(null);
const trigger = ref<HTMLButtonElement | null>(null);

function close(focus = false): void {
    open.value = false;
    if (focus) trigger.value?.focus();
}

function onOutside(event: PointerEvent): void {
    if (root.value && !root.value.contains(event.target as Node)) close();
}

watch(open, (isOpen) => {
    if (isOpen) {
        const rect = trigger.value?.getBoundingClientRect();
        const roomRight = window.innerWidth - (rect?.left ?? 0);
        const roomLeft = rect?.right ?? 0;
        alignEnd.value = roomLeft > roomRight;
        maxWidth.value = Math.min(280, Math.max(roomLeft, roomRight) - 16);
        document.addEventListener('pointerdown', onOutside);
    }
    else document.removeEventListener('pointerdown', onOutside);
});
onBeforeUnmount(() => document.removeEventListener('pointerdown', onOutside));
</script>

<template>
    <span ref="root" class="toggletip" @keydown.esc.stop="close(true)">
        <button
            ref="trigger"
            type="button"
            class="toggletip-button"
            :aria-expanded="open ? 'true' : 'false'"
            :aria-controls="id"
            :aria-label="`Wyjaśnienie: ${about}`"
            @click="open = !open"
        >?</button>
        <span :id="id" class="toggletip-text" :class="{ end: alignEnd }" :style="{ maxWidth: `${maxWidth}px` }" role="status">
            <template v-if="open">{{ text }}</template>
        </span>
    </span>
</template>
