<script setup lang="ts">
/**
 * The steps line with its history (B-ORDER-3, B-INVOICE-9 — AS-009): Tabler's counted steps, the current one marked,
 * under every step passed who took it and when (tabular figures — B-NUMBER-2). Horizontal on a desktop and a tablet,
 * vertical on a phone (`vertical`). It is a state, never a control: nothing in it presses (B-BADGE-1's spirit); a step
 * changes with the page's props at once, never animated (B-NUMBER-1, B-MOTION-11).
 */
export interface StepItem { key: string; label: string; who?: string | null; when?: string | null; current?: boolean }
defineProps<{ steps: StepItem[]; label: string; vertical?: boolean }>()
</script>

<template>
  <ul class="steps steps-counter tb-steps m-0" :class="{ 'steps-vertical': vertical }" :aria-label="label">
    <li v-for="s in steps" :key="s.key" class="step-item" :class="{ active: s.current }" :aria-current="s.current ? 'step' : undefined">
      <div class="fw-medium lh-sm">{{ s.label }}</div>
      <template v-if="s.who || s.when">
        <div v-if="s.who" class="text-secondary small lh-sm">{{ s.who }}</div>
        <div v-if="s.when" class="text-secondary small lh-sm tb-num">{{ s.when }}</div>
      </template>
    </li>
  </ul>
</template>
