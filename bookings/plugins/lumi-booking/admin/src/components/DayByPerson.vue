<script setup lang="ts">
import { computed } from "vue";
import type { Overview } from "../types";
import { dayLong, dayTimeline, pluralVisits } from "../lib/views";

const props = defineProps<{ overview: Overview; date: string }>();
const PX_PER_MIN = 0.9;
const tl = computed(() => dayTimeline(props.overview, props.date));
const height = computed(() => (tl.value.endHour - tl.value.startHour) * 60 * PX_PER_MIN);
</script>

<template>
  <section aria-labelledby="lp-people-h">
    <h2 id="lp-people-h" class="lp-h">Dzień wg osób</h2>
    <p class="lp-sub">{{ dayLong(date) }} · {{ tl.count }} {{ pluralVisits(tl.count) }}</p>
    <div class="lp-scroll" role="region" aria-label="Dzień wg osób, przewijany poziomo" tabindex="0">
      <div class="lp-tl" :style="{ '--cols': tl.columns.length }">
        <div class="lp-tl-head" aria-hidden="true">
          <span />
          <span v-for="c in tl.columns" :key="c.staffId">{{ c.name }}</span>
        </div>
        <div class="lp-tl-body" :style="{ height: `${height}px` }">
          <ol class="lp-tl-axis" aria-hidden="true">
            <li v-for="h in tl.hours" :key="h" :style="{ height: `${60 * PX_PER_MIN}px` }">{{ String(h).padStart(2, "0") }}:00</li>
          </ol>
          <section v-for="c in tl.columns" :key="c.staffId" class="lp-tl-col" :aria-label="`${c.name}: ${c.items.length} ${pluralVisits(c.items.length)}`">
            <article v-for="i in c.items" :key="i.id" class="lp-tl-item" :style="{ top: `${i.top * PX_PER_MIN}px`, height: `${i.height * PX_PER_MIN}px` }">
              <strong>{{ i.start }} {{ i.customer }}</strong>
              <span>{{ i.service }}</span>
            </article>
          </section>
        </div>
      </div>
    </div>
  </section>
</template>
