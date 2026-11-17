<script setup lang="ts">
import { computed, nextTick, ref } from "vue";
import type { Overview } from "../types";
import { bookingsOn, dayLong, pluralVisits, summarize } from "../lib/views";

const props = defineProps<{ overview: Overview; date: string; isToday: boolean; busyId?: number | null }>();
const emit = defineEmits<{ cancelBooking: [id: number] }>();
const asking = ref<number | null>(null);
/** Po otwarciu pytania fokus idzie na bezpieczną odpowiedź „Nie”, żeby klawiatura nie ginęła po zniknięciu przycisku. */
function openAsk(id: number): void {
  asking.value = id;
  void nextTick(() => document.querySelector<HTMLButtonElement>(`[data-ask="${id}"] .lp-no`)?.focus());
}
function closeAsk(id: number): void {
  asking.value = null;
  void nextTick(() => document.querySelector<HTMLButtonElement>(`[data-open-ask="${id}"]`)?.focus());
}
function confirmCancel(id: number): void {
  asking.value = null;
  emit("cancelBooking", id);
}
const list = computed(() => bookingsOn(props.overview, props.date));
const sum = computed(() => summarize(list.value));
const title = computed(() => (props.isToday ? "Wizyty na dziś" : `Wizyty: ${dayLong(props.date)}`));
</script>

<template>
  <section aria-labelledby="lp-today-h">
    <h2 id="lp-today-h" class="lp-h">{{ title }}</h2>
    <p class="lp-sub">
      <template v-if="sum.count">
        {{ sum.count }} {{ pluralVisits(sum.count) }} · {{ sum.people }} {{ sum.people === 1 ? "osoba" : "osoby" }} · pierwsza o {{ sum.first }}
      </template>
      <template v-else>Brak wizyt tego dnia.</template>
    </p>
    <ol v-if="sum.count" class="lp-list">
      <li v-for="b in list" :key="b.id" class="lp-item">
        <div class="lp-time">
          <strong>{{ b.start }}</strong>
          <span>do {{ b.end }}</span>
        </div>
        <div class="lp-body">
          <p class="lp-who">
            <span>{{ b.customer }}</span>
            <span class="lp-chip">Potwierdzona</span>
          </p>
          <p class="lp-what">{{ b.service }} · {{ b.staff }}</p>
          <div class="lp-actions">
            <a v-if="b.phone" class="lp-phone" :href="`tel:${b.phone.replace(/\s+/g, '')}`">{{ b.phone }}</a>
            <template v-if="asking === b.id">
              <span class="lp-ask" :data-ask="b.id" role="group" :aria-label="`Odwołać wizytę ${b.customer} o ${b.start}?`">
                Odwołać tę wizytę?
                <button type="button" class="lp-btn lp-danger" @click="confirmCancel(b.id)">Tak, odwołaj</button>
                <button type="button" class="lp-btn lp-no" @click="closeAsk(b.id)">Nie</button>
              </span>
            </template>
            <button v-else type="button" class="lp-btn" :data-open-ask="b.id" :disabled="busyId === b.id" :aria-label="`Odwołaj wizytę ${b.customer} o ${b.start}`" @click="openAsk(b.id)">Odwołaj</button>
          </div>
        </div>
      </li>
    </ol>
  </section>
</template>
