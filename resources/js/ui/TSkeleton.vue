<script setup lang="ts">
/** Tabler's placeholders under the law (B-STATE-4, -5): nothing for the first 200 ms (a fast load never flashes a
 *  skeleton), then a few lines / table rows / a card's body that pulse slowly (1.6 s, three times, then still; none
 *  under reduced motion). The content that replaces it fades in (B-STATE-13). `delay` 0 shows it at once (the /ui page). */
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { SKELETON_DELAY } from './motion'

const props = withDefaults(defineProps<{ variant?: 'text' | 'table' | 'card'; lines?: number; cols?: number; delay?: number }>(), {
  variant: 'text',
  lines: 3,
  cols: 4,
  delay: SKELETON_DELAY,
})
const widths = ['col-7', 'col-5', 'col-9', 'col-4', 'col-6', 'col-8']
const shown = ref(props.delay <= 0)
let timer: ReturnType<typeof setTimeout> | null = null
onMounted(() => {
  // the wait is a delay, not a motion: it stays under reduced motion too
  if (!shown.value) timer = setTimeout(() => (shown.value = true), props.delay)
})
onBeforeUnmount(() => timer && clearTimeout(timer))
</script>

<template>
  <div class="tb-skeleton" aria-busy="true" :aria-label="$t('ui.loading')">
    <template v-if="shown">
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
    </template>
  </div>
</template>
