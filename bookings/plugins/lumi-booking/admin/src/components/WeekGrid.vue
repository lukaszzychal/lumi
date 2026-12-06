<script setup lang="ts">
import { computed } from "vue";
import type { Overview } from "../types";
import { dayShort, pluralVisits, weekGrid, weekRange } from "../lib/views";

const props = defineProps<{ overview: Overview }>();
const emit = defineEmits<{ openDay: [date: string] }>();
const grid = computed(() => weekGrid(props.overview));
const range = computed(() => weekRange(props.overview.days));
</script>

<template>
  <section aria-labelledby="lp-week-h">
    <h2 id="lp-week-h" class="lp-h">Tydzień</h2>
    <p class="lp-sub">{{ range }} · wizyty i obłożenie</p>
    <div class="lp-scroll" role="region" aria-label="Tabela tygodnia, przewijana poziomo" tabindex="0">
      <table class="lp-table">
        <thead>
          <tr>
            <th scope="col"><span class="lp-sr">Osoba</span></th>
            <th v-for="d in overview.days" :key="d" scope="col"><button type="button" class="lp-day" :aria-label="`${dayShort(d)}, pokaż dzień`" @click="emit('openDay', d)">{{ dayShort(d) }}</button></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in grid" :key="row.staffId">
            <th scope="row">{{ row.name }}</th>
            <td v-for="c in row.cells" :key="c.date" :class="{ 'lp-off': c.off }">
              <template v-if="c.off">
                <span class="lp-offtext">wolne</span>
              </template>
              <button v-else type="button" class="lp-cell" :aria-label="`${row.name}, ${dayShort(c.date)}: ${c.count} ${pluralVisits(c.count)}, obłożenie ${Math.round((c.load ?? 0) * 100)}%. Pokaż dzień`" @click="emit('openDay', c.date)">
                <span class="lp-num">{{ c.count }}</span>
                <span class="lp-unit">{{ pluralVisits(c.count) }}</span>
                <span class="lp-bar">
                  <i :style="{ width: `${Math.round((c.load ?? 0) * 100)}%` }" />
                </span>
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="lp-note">Kliknij dzień lub komórkę, aby zobaczyć wizyty tego dnia. Pasek pokazuje obłożenie dnia (godziny zajęte do godzin pracy). Dzień bez godzin pracy lub z urlopem jest oznaczony „wolne”.</p>
  </section>
</template>
