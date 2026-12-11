<script setup lang="ts">
// The A2 slot picker (bookings/DESIGN.md, "wybór terminu"): week strip, morning/midday/evening groups,
// only free hours, aria-pressed on the chosen day and hour.
import type { BookingDay, FreeStart } from '~/utils/types'
import { dayCaption, dayName, dayParts, weekday, weekRange } from '~/utils/booking'

const props = defineProps<{ days: BookingDay[], date: string, selected: FreeStart | null, week: number, lastWeek: number, loading: boolean }>()
const emit = defineEmits<{ moveWeek: [by: number], pickDay: [day: BookingDay], pickHour: [start: FreeStart] }>()

const day = computed(() => props.days.find(d => d.date === props.date) ?? null)
const parts = computed(() => dayParts(day.value?.starts ?? []))
const weekLabel = computed(() => props.days.length ? weekRange(props.days[0]!.date, props.days[props.days.length - 1]!.date) : '')
const weekEmpty = computed(() => !props.loading && props.days.length > 0 && !props.days.some(d => d.starts.length))
</script>

<template>
  <div>
    <div class="week-nav">
      <button type="button" class="btn btn--ghost" :disabled="week === 0 || loading" aria-label="Poprzedni tydzień" @click="emit('moveWeek', -1)">‹</button>
      <p class="week-nav__label">{{ weekLabel }}</p>
      <button type="button" class="btn btn--ghost" :disabled="week >= lastWeek || loading" aria-label="Następny tydzień" @click="emit('moveWeek', 1)">›</button>
    </div>
    <ul class="days" aria-label="Dni tygodnia">
      <li v-for="d in days" :key="d.date">
        <button type="button" class="day" :aria-pressed="d.date === date" :disabled="!d.starts.length || loading" @click="emit('pickDay', d)">
          <span class="sr-only">{{ dayName(d.date) }}, </span>
          <span class="day__dow" aria-hidden="true">{{ weekday(d.date) }}</span>
          <span class="day__num" aria-hidden="true">{{ Number(d.date.slice(8)) }}</span>
          <span class="day__caption">{{ dayCaption(d.starts.length) }}</span>
        </button>
      </li>
    </ul>
    <div class="hours" :aria-busy="loading">
      <p v-if="weekEmpty" class="card__meta" role="status">W tym tygodniu nie ma wolnych godzin. Sprawdź następny tydzień.</p>
      <template v-else-if="day">
        <section v-for="p in parts" :key="p.id" :aria-labelledby="`part-${p.id}`" class="hours__part">
          <h3 :id="`part-${p.id}`" class="label">{{ p.label }} · {{ p.starts.length ? dayCaption(p.starts.length) : 'brak wolnych godzin' }}</h3>
          <ul v-if="p.starts.length" class="hours__grid">
            <li v-for="s in p.starts" :key="s.start">
              <button type="button" class="hour" :aria-pressed="selected?.start === s.start" @click="emit('pickHour', s)">{{ s.local }}</button>
            </li>
          </ul>
        </section>
      </template>
    </div>
  </div>
</template>
