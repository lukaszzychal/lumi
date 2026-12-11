<script setup lang="ts">
import { arcPath, arcPoint, progress } from '~/utils/points'

// The one bold element (DESIGN.md): the A2 sun arc, its dot moving towards the next reward. Decoration only.
const props = defineProps<{ balance: number, goal: number | null }>()
const dot = computed(() => arcPoint(progress(props.balance, props.goal)))
</script>

<template>
  <svg class="balance__arc" viewBox="0 0 120 64" aria-hidden="true" focusable="false">
    <path :d="arcPath()" fill="none" stroke="currentColor" stroke-opacity=".45" stroke-width="2" />
    <circle :cx="dot.x" :cy="dot.y" r="7" class="balance__dot" />
  </svg>
</template>
