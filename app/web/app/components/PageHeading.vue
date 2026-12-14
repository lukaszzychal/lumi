<script setup lang="ts">
// The heading takes the focus after a screen change, so a screen reader announces where the visitor is.
const props = defineProps<{ title: string, lead?: string }>()
const heading = ref<HTMLElement | null>(null)
useHead({ title: () => `${props.title} · Studio Lumi` })
onMounted(() => {
  if (history.state?.back) heading.value?.focus({ preventScroll: true })
})
</script>

<template>
  <header class="page-head">
    <h1 ref="heading" tabindex="-1">{{ title }}</h1>
    <p v-if="lead">{{ lead }}</p>
  </header>
</template>
