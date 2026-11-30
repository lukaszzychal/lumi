<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { cancelBooking, fetchOverview } from "./api";
import BookingDetails from "./components/BookingDetails.vue";
import DayByPerson from "./components/DayByPerson.vue";
import TodayList from "./components/TodayList.vue";
import WeekGrid from "./components/WeekGrid.vue";
import { addDays, dayLong, mondayOf, todayWarsaw } from "./lib/views";
import type { BookingRow, Overview, PanelConfig } from "./types";

const props = defineProps<{ config: PanelConfig }>();
type View = "today" | "people" | "week";

const view = ref<View>("today");
const today = todayWarsaw();
const anchor = ref(today);
const data = ref<Overview | null>(null);
const error = ref("");
const loading = ref(false);
let controller: AbortController | null = null;

const from = computed(() => (view.value === "week" ? mondayOf(anchor.value) : anchor.value));
const days = computed(() => (view.value === "week" ? 7 : 1));
const step = computed(() => (view.value === "week" ? 7 : 1));
const label = computed(() => (view.value === "week" ? "tydzień" : "dzień"));
const status = computed(() => (loading.value ? "Ładuję dane…" : view.value === "week" ? "Widok tygodnia" : dayLong(anchor.value)));
const details = ref<BookingRow | null>(null);
const busyId = ref<number | null>(null);
const notice = ref("");
const noticeEl = ref<HTMLElement | null>(null);

async function load(): Promise<void> {
  controller?.abort();
  controller = new AbortController();
  loading.value = true;
  error.value = "";
  try {
    data.value = await fetchOverview(props.config, from.value, days.value, controller.signal);
  } catch (e) {
    if ((e as Error).name === "AbortError") return;
    data.value = null;
    error.value = (e as Error).message || "Nie udało się pobrać danych.";
  } finally {
    loading.value = false;
  }
}

function openDay(date: string): void {
  anchor.value = date;
  view.value = "people";
}

async function onCancel(id: number): Promise<void> {
  details.value = null;
  busyId.value = id;
  error.value = "";
  try {
    const mailed = await cancelBooking(props.config, id);
    notice.value = "Wizyta odwołana. Termin znów jest wolny. " + (mailed ? "Klientka dostała wiadomość (demo: skrzynka testowa, nic nie wychodzi na zewnątrz)." : "Wiadomość do klientki nie została wysłana.");
    await load();
    await nextTick();
    noticeEl.value?.focus(); // przycisk zniknął z listy: fokus na komunikacie o wyniku
  } catch (e) {
    error.value = (e as Error).message || "Nie udało się odwołać wizyty.";
  } finally {
    busyId.value = null;
  }
}

function move(dir: -1 | 1): void {
  anchor.value = addDays(anchor.value, dir * step.value);
}

watch([from, days], load);
onMounted(load);
onBeforeUnmount(() => controller?.abort());
</script>

<template>
  <div class="lp">
    <div class="lp-top">
      <p class="lp-brand">Studio Lumi · panel</p>
      <p class="lp-demo">Demo: fikcyjny salon, zmiany znikają codziennie o 3:00</p>
    </div>

    <div class="lp-bar-nav">
      <div class="lp-tabs" role="group" aria-label="Widok">
        <button type="button" class="lp-tab" :aria-pressed="view === 'today'" @click="view = 'today'">Dziś</button>
        <button type="button" class="lp-tab" :aria-pressed="view === 'people'" @click="view = 'people'">Wg osób</button>
        <button type="button" class="lp-tab" :aria-pressed="view === 'week'" @click="view = 'week'">Tydzień</button>
      </div>
      <div class="lp-move">
        <button type="button" class="lp-btn" :aria-label="`Wstecz: poprzedni ${label}`" @click="move(-1)">‹ Wstecz</button>
        <button type="button" class="lp-btn" @click="anchor = today">Dziś</button>
        <button type="button" class="lp-btn" :aria-label="`Dalej: następny ${label}`" @click="move(1)">Dalej ›</button>
      </div>
    </div>

    <p class="lp-sr" role="status" aria-live="polite">{{ status }}</p>
    <p v-if="notice" ref="noticeEl" tabindex="-1" class="lp-notice" role="status">{{ notice }} <button type="button" class="lp-btn" @click="notice = ''">Zamknij</button></p>
    <p v-if="error" class="lp-error" role="alert">{{ error }} <button type="button" class="lp-btn" @click="load">Spróbuj ponownie</button></p>
    <p v-else-if="loading && !data" class="lp-sub">Ładuję dane…</p>
    <template v-else-if="data">
      <TodayList v-if="view === 'today'" :overview="data" :date="anchor" :is-today="anchor === today" :busy-id="busyId" @cancel-booking="onCancel" @show-details="details = $event" />
      <DayByPerson v-else-if="view === 'people'" :overview="data" :date="anchor" @show-details="details = $event" />
      <WeekGrid v-else :overview="data" @open-day="openDay" />
    </template>
    <BookingDetails v-if="details" :key="details.id" :booking="details" :busy="busyId === details.id" @close="details = null" @cancel-booking="onCancel" />
  </div>
</template>
