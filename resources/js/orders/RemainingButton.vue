<script setup lang="ts">
/**
 * B-REMAIN-1, -2: «Մնացած» — outlined in orange («needs a look», never a main action), its count of lines in a filled
 * orange badge; hidden when 0 on a row or an order (`hideZero`), disabled when 0 as the page's global button.
 */
import { TButton } from '@/ui'
import { useOrders } from './useOrders'

withDefaults(defineProps<{ count: number; hideZero?: boolean; size?: 'sm' | 'md' }>(), { hideZero: true, size: 'md' })
const emit = defineEmits<{ open: [] }>()
const { t } = useOrders()
</script>

<template>
  <TButton v-if="count > 0 || !hideZero" variant="attention" :size="size" class="text-nowrap" :disabled="count === 0" @click.stop="emit('open')">
    {{ t('orders.remaining') }}<span v-if="count > 0" class="badge bg-orange text-orange-fg tb-count-badge tb-num">{{ count }}</span>
  </TButton>
</template>
