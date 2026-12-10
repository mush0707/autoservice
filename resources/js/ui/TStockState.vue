<script setup lang="ts">
/** In stock · low · none — a coloured dot and the words, never colour alone. */
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import TBadge, { type BadgeTone } from './TBadge.vue'
import { stockLevel, type StockLevel } from './logic/stock'

const props = defineProps<{ qty: number; min?: number; unit?: string; showQty?: boolean }>()
const { t } = useI18n()
const level = computed(() => stockLevel(props.qty, props.min))
const tone: Record<StockLevel, BadgeTone> = { in: 'green', low: 'yellow', none: 'red' }
</script>

<template>
  <TBadge :tone="tone[level]" dot :data-level="level">
    {{ t(`ui.stock.${level}`) }}<template v-if="showQty && level !== 'none'"> · <span class="tb-num">{{ qty }}</span><template v-if="unit">&nbsp;{{ unit }}</template></template>
  </TBadge>
</template>
