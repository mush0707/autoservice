<script setup lang="ts">
/** Tabler's placeholders: a few text lines, table rows, or a card's body while it loads. */
withDefaults(defineProps<{ variant?: 'text' | 'table' | 'card'; lines?: number; cols?: number }>(), { variant: 'text', lines: 3, cols: 4 })
const widths = ['col-7', 'col-5', 'col-9', 'col-4', 'col-6', 'col-8']
</script>

<template>
  <div class="placeholder-glow" aria-busy="true" :aria-label="$t('ui.loading')">
    <template v-if="variant === 'table'">
      <div v-for="r in lines" :key="r" class="d-flex gap-3 py-2 border-bottom">
        <span v-for="c in cols" :key="c" class="placeholder flex-fill" :class="c === 1 ? 'col-3' : 'col-2'" />
      </div>
    </template>
    <template v-else-if="variant === 'card'">
      <div class="placeholder col-5 mb-3" style="height: 1.25rem" />
      <div v-for="r in lines" :key="r" class="placeholder mb-2 d-block" :class="widths[r % widths.length]" />
    </template>
    <template v-else>
      <div v-for="r in lines" :key="r" class="placeholder mb-2 d-block" :class="widths[r % widths.length]" />
    </template>
  </div>
</template>
