<script setup lang="ts">
/** A work order's status (B-WORK-4): its word on its tone — the colour never alone (B-BADGE-2). */
import { TBadge } from '@/ui'
import { useCs } from '@/clients/useCs'
import type { WoStatus } from '@/clients/types'

defineProps<{ status: WoStatus }>()
const { statusText, tone } = useCs()
</script>

<template>
  <TBadge :tone="tone(status)">{{ statusText(status) }}</TBadge>
</template>
