<script setup lang="ts">
import type { Visit } from '~/utils/types'
import { points, visitDay, visitTime } from '~/utils/format'

defineProps<{ visit: Visit }>()

const STATE_LABEL: Record<Visit['state'], string> = {
  upcoming: 'zaplanowana',
  in_progress: 'trwa',
  completed: 'odbyta',
  cancelled: 'odwołana',
}
</script>

<template>
  <div>
    <div class="visit__line">
      <h3>{{ visit.service }}</h3>
      <span class="visit__state" :class="`visit__state--${visit.state}`">{{ STATE_LABEL[visit.state] }}</span>
    </div>
    <p class="card__meta">
      {{ visitDay(visit.start) }}, {{ visitTime(visit.start) }} · {{ visit.staff }}
    </p>
    <p v-if="visit.points > 0" class="visit__points">+ {{ points(visit.points) }}</p>
  </div>
</template>
