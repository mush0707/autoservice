<script setup lang="ts">
/**
 * A car's number plate (the approved design D-AS-41, AS-022): the plate's own frame in the monospace face, one line; a
 * search's hit marked inside it (`hit` — B-SEARCH-1's «spaces and dashes ignored», `splitHit`). A state, never a control
 * (B-BADGE-1): nothing in it presses.
 */
import { computed } from 'vue'
import { splitHit } from '@/warehouse/logic'

const props = defineProps<{ plate: string | null; hit?: string; size?: 'sm' | 'md' }>()
const parts = computed(() => splitHit(props.plate ?? '', props.hit ?? ''))
</script>

<template>
  <span v-if="plate" class="tb-plate" :class="{ 'tb-plate-md': size === 'md' }">{{ parts[0] }}<mark v-if="parts[1]" class="p-0">{{ parts[1] }}</mark>{{ parts[2] }}</span>
</template>
