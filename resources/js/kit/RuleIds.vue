<script setup lang="ts">
/** The /ui page: the law's rule ids a demo carries (program/design/behaviours.md), small and quiet beside it. */
defineProps<{ ids: string[] }>()
</script>

<template>
  <span class="tb-rules" :aria-label="`program/design/behaviours.md: ${ids.join(', ')}`">
    <span v-for="id in ids" :key="id" class="tb-rule">{{ id }}</span>
  </span>
</template>
