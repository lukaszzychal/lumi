<script setup lang="ts">
import { computed } from "vue";
import type { BookingRow, Overview } from "../types";
import { bookingsOn, dayLong, pluralPeople, pluralVisits, summarize } from "../lib/views";
import CancelBooking from "./CancelBooking.vue";

const props = defineProps<{ overview: Overview; date: string; isToday: boolean; busyId?: number | null }>();
const emit = defineEmits<{ cancelBooking: [id: number]; showDetails: [booking: BookingRow] }>();
const list = computed(() => bookingsOn(props.overview, props.date));
const sum = computed(() => summarize(list.value));
const title = computed(() => (props.isToday ? "Wizyty na dziś" : `Wizyty: ${dayLong(props.date)}`));
</script>

<template>
  <section aria-labelledby="lp-today-h">
    <h2 id="lp-today-h" class="lp-h">{{ title }}</h2>
    <p class="lp-sub">
      <template v-if="sum.count">{{ sum.count }} {{ pluralVisits(sum.count) }} · {{ sum.people }} {{ pluralPeople(sum.people) }} · pierwsza o {{ sum.first }}</template>
      <template v-else>Brak wizyt tego dnia.</template>
    </p>
    <ol v-if="sum.count" class="lp-list">
      <li v-for="b in list" :key="b.id" class="lp-item">
        <div class="lp-time">
          <strong>{{ b.start }}</strong>
          <span>do {{ b.end }}</span>
        </div>
        <div class="lp-body">
          <p class="lp-who">{{ b.customer }}</p>
          <p class="lp-what">{{ b.service }}</p>
          <p class="lp-what">{{ b.staff }} · {{ b.minutes }} min<template v-if="b.price"> · {{ b.price }}</template></p>
        </div>
        <div class="lp-contact">
          <span class="lp-chip">Potwierdzona</span>
          <a v-if="b.phoneHref" class="lp-phone" :href="b.phoneHref">{{ b.phone }}</a>
          <span v-else class="lp-phone">tel. {{ b.phone }}</span>
        </div>
        <div class="lp-actions">
          <button type="button" class="lp-btn" :aria-label="`Szczegóły wizyty ${b.customer} o ${b.start}`" @click="emit('showDetails', b)">Szczegóły</button>
          <CancelBooking :booking="b" :busy="busyId === b.id" @confirm="emit('cancelBooking', $event)" />
        </div>
      </li>
    </ol>
  </section>
</template>
