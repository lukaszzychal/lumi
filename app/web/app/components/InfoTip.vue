<script setup lang="ts">
// "Jak to działa?" next to an action that is not obvious. A disclosure (button + aria-expanded), not a hover tooltip:
// works with touch and keyboard; Esc or a tap elsewhere closes it and focus goes back to the button.
defineProps<{ label: string }>()
const open = ref(false)
const id = useId()
const root = ref<HTMLElement | null>(null)
const button = ref<HTMLButtonElement | null>(null)

function onKey(e: KeyboardEvent) {
  if (e.key === 'Escape' && open.value) {
    open.value = false
    button.value?.focus()
  }
}
function onPointer(e: PointerEvent) {
  if (open.value && root.value && !root.value.contains(e.target as Node)) open.value = false
}
onMounted(() => {
  document.addEventListener('keydown', onKey)
  document.addEventListener('pointerdown', onPointer)
})
onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKey)
  document.removeEventListener('pointerdown', onPointer)
})
</script>

<template>
  <div ref="root" class="info">
    <button ref="button" type="button" class="info__button" :aria-expanded="open" :aria-controls="id" @click="open = !open">
      <span class="info__icon" aria-hidden="true">i</span>{{ label }}
    </button>
    <div v-show="open" :id="id" class="info__panel">
      <slot />
    </div>
  </div>
</template>
