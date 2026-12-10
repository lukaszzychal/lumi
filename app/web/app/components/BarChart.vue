<script setup lang="ts">
import { bars, peakIndex } from '~/utils/chart'

// Bars drawn as SVG with a text summary for screen readers, and the same numbers in a table below (WCAG 1.1.1).
const props = defineProps<{
  title: string
  summary: string
  rows: Array<{ label: string, value: number }>
  columnLabel: string
  valueLabel: string
}>()

const WIDTH = 320
const HEIGHT = 120
const geometry = computed(() => bars(props.rows, WIDTH, HEIGHT))
const peak = computed(() => peakIndex(props.rows.map(r => r.value)))
const id = useId()
</script>

<template>
  <section class="card" :aria-labelledby="`${id}-title`">
    <h2 :id="`${id}-title`">{{ title }}</h2>
    <svg class="chart" :viewBox="`0 -16 ${WIDTH} ${HEIGHT + 36}`" role="img" :aria-label="summary">
      <g v-for="(bar, i) in geometry" :key="bar.label">
        <rect :x="bar.x" :y="bar.y" :width="bar.width" :height="Math.max(bar.height, 1)" rx="2" fill="currentColor" :class="{ 'chart__bar--peak': i === peak }" />
        <text class="chart__value" :x="bar.x + bar.width / 2" :y="bar.y - 4" text-anchor="middle">{{ bar.value }}</text>
        <text :x="bar.x + bar.width / 2" :y="HEIGHT + 14" text-anchor="middle">{{ bar.label }}</text>
      </g>
    </svg>
    <details class="data-table">
      <summary>Pokaż dane w tabeli</summary>
      <table>
        <caption class="sr-only">{{ title }}</caption>
        <thead><tr><th scope="col">{{ columnLabel }}</th><th scope="col" class="num">{{ valueLabel }}</th></tr></thead>
        <tbody>
          <tr v-for="row in rows" :key="row.label"><td>{{ row.label }}</td><td class="num">{{ row.value }}</td></tr>
        </tbody>
      </table>
    </details>
  </section>
</template>
