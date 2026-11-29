<script setup lang="ts">
import { onMounted, useTemplateRef } from "vue";
import type { BookingRow } from "../types";
import { dateTimeLabel, dayLong } from "../lib/views";
import CancelBooking from "./CancelBooking.vue";

defineProps<{ booking: BookingRow; busy: boolean }>();
const emit = defineEmits<{ close: []; cancelBooking: [id: number] }>();
const dialog = useTemplateRef<HTMLDialogElement>("dialog");

// A native modal dialog keeps the focus inside, closes on Escape and gives the focus back.
onMounted(() => dialog.value?.showModal());
function closeOnBackdrop(event: MouseEvent): void {
  if (event.target === dialog.value) dialog.value?.close();
}
</script>

<template>
  <dialog ref="dialog" class="lp-dialog" aria-labelledby="lp-details-h" @close="emit('close')" @click="closeOnBackdrop">
    <div class="lp-dialog-box">
      <div class="lp-dialog-top">
        <h2 id="lp-details-h" class="lp-h">{{ booking.customer }}</h2>
        <button type="button" class="lp-btn" @click="dialog?.close()">Zamknij</button>
      </div>
      <p class="lp-dialog-when">{{ dayLong(booking.date) }}, {{ booking.start }}–{{ booking.end }}</p>
      <dl class="lp-kv">
        <div><dt>Usługa</dt><dd>{{ booking.service }}</dd></div>
        <div><dt>Osoba</dt><dd>{{ booking.staff }}</dd></div>
        <div><dt>Czas</dt><dd>{{ booking.minutes }} min</dd></div>
        <div v-if="booking.price"><dt>Cena</dt><dd>{{ booking.price }}</dd></div>
        <div><dt>Telefon</dt><dd><a v-if="booking.phoneHref" :href="booking.phoneHref">{{ booking.phone }}</a><template v-else>{{ booking.phone }}</template></dd></div>
        <div><dt>E-mail</dt><dd>{{ booking.email }}</dd></div>
        <div><dt>Uwagi</dt><dd>{{ booking.notes === null ? "ukryte na koncie demo" : booking.notes || "brak" }}</dd></div>
        <div><dt>Umówiona</dt><dd>{{ dateTimeLabel(booking.bookedAt) }}</dd></div>
        <div><dt>Przypomnienie</dt><dd>{{ booking.remindedAt ? `wysłane ${dateTimeLabel(booking.remindedAt)}` : "jeszcze niewysłane" }}</dd></div>
      </dl>
      <div class="lp-dialog-actions">
        <CancelBooking :booking="booking" :busy="busy" @confirm="emit('cancelBooking', $event)" />
      </div>
    </div>
  </dialog>
</template>
