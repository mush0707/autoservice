<script setup lang="ts">
/**
 * O9 — an order's «Մնացած» (B-REMAIN-3): the lines its invoice did not fill — the part and its code, ordered, in the
 * invoice (green — the only success colour here, a confirmed quantity: B-BADGE-2), remaining. Read-only: reordering is the
 * general list's (D-AS-4). A centred window at every width (B-MODAL-1); a table on a desktop and a tablet, rows on a phone
 * (B-TABLE-7). It closes on an outside press (an info window — B-MODAL-7).
 */
import { TButton, TErrorState, TModal, useMedia, PHONE } from '@/ui'
import { useSlow } from './useSlow'
import { fmtQty } from '@/warehouse/logic'
import { useOrders } from './useOrders'
import type { RemainingLine } from './types'

const props = defineProps<{ number: string; lines: RemainingLine[] | null; error?: boolean }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ retry: [] }>()
/** B-STATE-4: the loading line only after `--delay-loading`. */
const slow = useSlow(() => open.value && !props.lines)
const { t, partName } = useOrders()
const phone = useMedia(PHONE)
</script>

<template>
  <TModal v-model:open="open" :title="t('orders.rem.orderTitle', { number })" size="lg">
    <div class="d-flex flex-column gap-3">
      <div class="text-secondary">{{ t('orders.rem.lead') }}</div>
      <TErrorState v-if="error" @retry="emit('retry')" />
      <div v-else-if="!lines" class="text-secondary" role="status"><template v-if="slow"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true" />{{ t('orders.rem.loading') }}</template></div>
      <div v-else-if="!phone" class="table-responsive border rounded">
        <table class="table table-vcenter card-table m-0">
          <thead>
            <tr>
              <th style="width: 52%">{{ t('orders.show.part') }} · {{ t('orders.imp.colCode') }}</th>
              <th class="text-end" style="width: 16%">{{ t('orders.show.ordered') }}</th>
              <th class="text-end" style="width: 16%">{{ t('orders.rem.colInInv') }}</th>
              <th class="text-end" style="width: 16%">{{ t('orders.show.remaining') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="l in lines" :key="l.id">
              <td><div class="fw-medium lh-sm">{{ partName(l.part) }}</div><div class="font-monospace small">{{ l.part.oem_code }}</div></td>
              <td class="text-end tb-num">{{ fmtQty(l.ordered) }}</td>
              <td class="text-end tb-num text-green fw-bold">{{ fmtQty(l.confirmed) }}</td>
              <td class="text-end tb-num fw-bold">{{ fmtQty(l.remaining) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="list-group">
        <div v-for="l in lines" :key="l.id" class="list-group-item">
          <div class="fw-medium lh-sm">{{ partName(l.part) }}</div>
          <div class="font-monospace small">{{ l.part.oem_code }}</div>
          <div class="d-grid tb-num mt-2" style="grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px">
            <div><div class="text-secondary small">{{ t('orders.show.ordered') }}</div>{{ fmtQty(l.ordered) }}</div>
            <div><div class="text-secondary small">{{ t('orders.rem.colInInv') }}</div><span class="text-green fw-bold">{{ fmtQty(l.confirmed) }}</span></div>
            <div><div class="text-secondary small">{{ t('orders.show.remaining') }}</div><span class="fw-bold">{{ fmtQty(l.remaining) }}</span></div>
          </div>
        </div>
      </div>
      <div class="form-hint">{{ t('orders.rem.readOnly') }}</div>
    </div>
    <template #footer="{ close }">
      <TButton @click="close">{{ t('orders.close') }}</TButton>
    </template>
  </TModal>
</template>
