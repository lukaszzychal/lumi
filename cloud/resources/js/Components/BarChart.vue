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
const rowHeight = 30;
const width = 600;
const labelWidth = 170;
const verticalHeight = 180;
const barGap = computed(() => (props.rows.length > 20 ? 2 : 6));
const columnWidth = computed(() => (width - 40) / Math.max(1, props.rows.length));

function shortLabel(label: string): string {
    return label.length > 22 ? `${label.slice(0, 21)}…` : label;
}
</script>

<template>
    <figure class="chart" style="margin: 0">
        <figcaption class="label" style="margin-bottom: 8px">{{ title }}</figcaption>
        <svg
            v-if="orientation === 'horizontal'"
            :viewBox="`0 0 ${width} ${rows.length * rowHeight + 4}`"
            aria-hidden="true"
            focusable="false"
        >
            <g v-for="(row, i) in rows" :key="row.label" :transform="`translate(0 ${i * rowHeight})`">
                <text x="0" y="19">{{ shortLabel(row.label) }}</text>
                <rect class="bar" :x="labelWidth" y="6" rx="2" :width="Math.max(2, ((width - labelWidth - 90) * row.value) / max)" height="16" />
                <text :x="labelWidth + Math.max(2, ((width - labelWidth - 90) * row.value) / max) + 6" y="19">{{ row.display }}</text>
            </g>
        </svg>
        <svg v-else :viewBox="`0 0 ${width} ${verticalHeight + 24}`" aria-hidden="true" focusable="false">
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
            <text x="20" :y="verticalHeight + 18">{{ rows[0]?.label }}</text>
            <text :x="width - 20" :y="verticalHeight + 18" text-anchor="end">{{ rows[rows.length - 1]?.label }}</text>
        </svg>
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
