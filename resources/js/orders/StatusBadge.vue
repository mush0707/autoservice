<script setup lang="ts">
/** B-ORDER-1: an order's (or an invoice's) status — its tone and always its word (B-BADGE-2); a state, never pressable. */
import { TBadge } from '@/ui'
import { useOrders } from './useOrders'
import type { OrderStatus } from './types'

defineProps<{ status: OrderStatus }>()
const { statusText, tone } = useOrders()
</script>

<template>
  <TBadge :tone="tone(status)">{{ statusText(status) }}</TBadge>
</template>
