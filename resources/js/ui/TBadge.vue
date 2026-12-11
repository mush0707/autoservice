<script setup lang="ts">
/** Tabler's light badge; a tone never carries meaning alone — the words do. */
export type BadgeTone = 'gray' | 'blue' | 'azure' | 'cyan' | 'green' | 'yellow' | 'orange' | 'red' | 'purple'
withDefaults(defineProps<{ tone?: BadgeTone; dot?: boolean }>(), { tone: 'gray' })
const cls: Record<BadgeTone, string> = {
  gray: 'bg-secondary-lt',
  blue: 'bg-blue-lt',
  azure: 'bg-azure-lt',
  cyan: 'bg-cyan-lt',
  green: 'bg-green-lt',
  yellow: 'bg-yellow-lt',
  orange: 'bg-orange-lt',
  red: 'bg-red-lt',
  purple: 'bg-purple-lt',
}
const dotCls: Record<BadgeTone, string> = {
  gray: 'status-secondary',
  blue: 'status-blue',
  azure: 'status-azure',
  cyan: 'status-cyan',
  green: 'status-green',
  yellow: 'status-yellow',
  orange: 'status-orange',
  red: 'status-red',
  purple: 'status-purple',
}
</script>

<template>
  <span class="badge" :class="cls[tone]">
    <span v-if="dot" class="status-dot me-1" :class="dotCls[tone]" aria-hidden="true" />
    <slot />
  </span>
</template>
