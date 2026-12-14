<script setup lang="ts">
import { computed } from 'vue';

/**
 * Horizontal or vertical bars in plain SVG, hidden from screen readers; the same numbers are always
 * available as a table under "Pokaż dane w tabeli" (WCAG: content not only as a picture).
 */
const props = withDefaults(
    defineProps<{
        title: string;
        rows: { label: string; value: number; display: string }[];
        valueLabel?: string;
        orientation?: 'horizontal' | 'vertical';
    }>(),
    { valueLabel: 'Wartość', orientation: 'horizontal' },
);

const max = computed(() => Math.max(1, ...props.rows.map((r) => r.value)));
const width = 600;
const verticalHeight = 180;
const barGap = computed(() => (props.rows.length > 20 ? 2 : 6));
const columnWidth = computed(() => (width - 40) / Math.max(1, props.rows.length));

/** Share of the longest bar, in percent; at least a sliver so a zero still shows where the row is. */
function share(value: number): string {
    return `${Math.max(1, (100 * value) / max.value).toFixed(2)}%`;
}
</script>

<template>
    <figure class="chart" style="margin: 0">
        <figcaption class="label" style="margin-bottom: 8px">{{ title }}</figcaption>
        <!-- Horizontal bars are HTML, so labels keep their real size on a phone (SVG text would scale down). -->
        <div v-if="orientation === 'horizontal'" class="hbars" aria-hidden="true">
            <div v-for="row in rows" :key="row.label" class="hbar">
                <span class="hbar-label">{{ row.label }}</span>
                <span class="hbar-track"><span class="hbar-fill" :style="{ width: share(row.value) }" /></span>
                <span class="hbar-value">{{ row.display }}</span>
            </div>
        </div>
        <svg v-else :viewBox="`0 0 ${width} ${verticalHeight}`" aria-hidden="true" focusable="false">
            <g v-for="(row, i) in rows" :key="row.label">
                <rect
                    :class="row.value > 0 ? 'bar' : 'bar-muted'"
                    :x="20 + i * columnWidth + barGap / 2"
                    :y="verticalHeight - Math.max(2, (verticalHeight * row.value) / max)"
                    :width="Math.max(1, columnWidth - barGap)"
                    :height="Math.max(2, (verticalHeight * row.value) / max)"
                    rx="1"
                />
            </g>
        </svg>
        <div v-if="orientation === 'vertical'" class="vbar-axis" aria-hidden="true">
            <span>{{ rows[0]?.label }}</span>
            <span>{{ rows[rows.length - 1]?.label }}</span>
        </div>
        <details>
            <summary>Pokaż dane w tabeli</summary>
            <div class="table-wrap">
                <table>
                    <caption class="sr-only">{{ title }}</caption>
                    <thead>
                        <tr><th scope="col">Pozycja</th><th scope="col" class="num">{{ valueLabel }}</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in rows" :key="row.label">
                            <td>{{ row.label }}</td>
                            <td class="num">{{ row.display }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </details>
    </figure>
</template>
