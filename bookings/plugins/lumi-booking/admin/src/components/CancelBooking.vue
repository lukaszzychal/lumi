<script setup lang="ts">
import { nextTick, ref, useTemplateRef } from "vue";
import type { BookingRow } from "../types";

const props = defineProps<{ booking: BookingRow; busy: boolean }>();
const emit = defineEmits<{ confirm: [id: number] }>();
const asking = ref(false);
const noButton = useTemplateRef<HTMLButtonElement>("no");
const openButton = useTemplateRef<HTMLButtonElement>("open");

// Focus goes to the safe answer, and back to the button, so the keyboard never loses its place.
async function ask(): Promise<void> {
  asking.value = true;
  await nextTick();
  noButton.value?.focus();
}
async function keep(): Promise<void> {
  asking.value = false;
  await nextTick();
  openButton.value?.focus();
}
function confirm(): void {
  asking.value = false;
  emit("confirm", props.booking.id);
}
</script>

<template>
  <span v-if="asking" class="lp-ask" role="group" :aria-label="`Odwołać wizytę ${booking.customer} o ${booking.start}?`">
    <span>Odwołać tę wizytę?</span>
    <button type="button" class="lp-btn lp-danger" @click="confirm">Tak, odwołaj</button>
    <button ref="no" type="button" class="lp-btn lp-no" @click="keep">Nie</button>
  </span>
  <button v-else ref="open" type="button" class="lp-btn" :disabled="busy" :aria-label="`Odwołaj wizytę ${booking.customer} o ${booking.start}`" @click="ask">Odwołaj</button>
</template>
