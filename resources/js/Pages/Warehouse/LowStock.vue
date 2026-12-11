<script setup lang="ts">
/**
 * Պահեստ · Քիչ մնացորդ (D5 — the approved design, AS-003): the parts whose total is below their minimum, the furthest
 * below first (the server's order — B-LOW-1, -2): what is there with its state, the minimum, what is missing in amber
 * (a state, never a pulse — B-LOW-5) and «Տեղադրել», which opens the part's page with its put window (B-STOCK-1). A row
 * opens the part. On a phone a list; the empty state has no action (B-LOW-4).
 * Rules carried: B-LOW-1…5, B-TABLE-*, B-ROW-1…4, B-STATE-2, B-PRESS-*.
 */
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { IconCircleCheck } from '@tabler/icons-vue'
import { TBadge, TButton, TDataTable, TEmptyState, useMedia, PHONE, type Column } from '@/ui'
import WarehouseFrame from '@/warehouse/WarehouseFrame.vue'
import { sectionIcon } from '@/warehouse/icons'
import { STATE_TONE, fmtQty, stockState } from '@/warehouse/logic'
import { useWh } from '@/warehouse/useWh'
import { rememberList } from '@/warehouse/useVisitState'
import { isModifiedClick, pressNavigate } from '@/ui/navigate'
import type { LowRow } from '@/warehouse/types'

const props = defineProps<{ parts: LowRow[]; lowStockCount: number }>()
const { t, name, qty, can } = useWh()
const phone = useMedia(PHONE)

const rows = computed(() =>
  props.parts.map((p) => {
    const state = stockState(p.total, true)
    return { ...p, key: p.id, label: name(p), state, tone: STATE_TONE[state], have: qty(p.total, p.unit), min: fmtQty(p.min_stock), missing: `−${qty(p.short, p.unit)}`, icon: sectionIcon(null) }
  }),
)
type Row = (typeof rows.value)[number]
const columns = computed<Column<Row>[]>(() => [
  { key: 'label', label: t('wh.parts.col.name'), width: '40%' },
  { key: 'have', label: t('wh.low.have'), align: 'end', width: '14%' },
  { key: 'min', label: t('wh.low.min'), align: 'end', numeric: true, width: '12%' },
  { key: 'missing', label: t('wh.low.missing'), align: 'end', width: '16%' },
  { key: 'put', label: '', align: 'end', width: '18%' },
])
const open = (r: Row) => router.visit(`/warehouse/parts/${r.id}`)
const put = (r: Row, e: MouseEvent) => pressNavigate(e, `/warehouse/parts/${r.id}?put=1`)
function keepModified(e: MouseEvent) {
  if (isModifiedClick(e)) e.stopPropagation()
  else e.preventDefault()
}
rememberList()
</script>

<template>
  <WarehouseFrame tab="low" :low-count="lowStockCount">
    <div v-if="!parts.length" class="card">
      <div class="card-header"><h3 class="card-title">{{ t('wh.low.title') }}</h3></div>
      <TEmptyState :icon="IconCircleCheck" :title="t('wh.low.emptyTitle')" :text="t('wh.low.emptyText')" />
    </div>
    <template v-else>
      <div class="d-flex align-items-baseline gap-2 mb-2">
        <h3 class="card-title m-0 flex-fill">{{ t('wh.low.title') }}</h3>
        <span class="text-secondary small">{{ t('wh.low.sub') }}</span>
      </div>
      <TDataTable :columns="columns" :rows="rows" row-key="key" :label="t('wh.low.label')" :searchable="false" clickable server-paged :stacked="phone" @row-click="open">
        <template #cell-label="{ row }">
          <div class="d-flex gap-2 align-items-center">
            <span class="avatar avatar-sm tb-wh-avatar"><component :is="row.icon" :size="16" aria-hidden="true" /></span>
            <div class="min-w-0">
              <a :href="`/warehouse/parts/${row.id}`" class="text-reset fw-medium d-block lh-sm" @click="keepModified">{{ row.label }}</a>
              <span class="font-monospace text-secondary small">{{ row.oem_code ?? '—' }}</span>
            </div>
          </div>
        </template>
        <template #cell-have="{ row }">
          <div class="tb-num text-nowrap">{{ row.have }}</div>
          <TBadge :tone="row.tone">{{ t(`wh.state.${row.state}`) }}</TBadge>
        </template>
        <template #cell-min="{ row }"><span class="text-secondary">{{ row.min }}</span></template>
        <template #cell-missing="{ row }"><span class="tb-num fw-bold text-orange text-nowrap">{{ row.missing }}</span></template>
        <template #cell-put="{ row }">
          <TButton v-if="can('warehouse.stock.receive')" size="sm" @click.stop="put(row, $event)">{{ t('wh.put') }}</TButton>
        </template>
        <template #item="{ row }">
          <div class="d-flex gap-3 align-items-start">
            <span class="avatar tb-wh-avatar"><component :is="row.icon" :size="20" aria-hidden="true" /></span>
            <div class="flex-fill min-w-0">
              <div class="fw-medium lh-sm">{{ row.label }}</div>
              <div class="font-monospace text-secondary small">{{ row.oem_code ?? '—' }}</div>
              <div class="tb-num mt-2 d-flex gap-2 align-items-center flex-wrap">
                <TBadge :tone="row.tone">{{ t(`wh.state.${row.state}`) }}</TBadge>
                <span>{{ fmtQty(row.total) }} / {{ row.min }}</span>
                <span class="fw-bold text-orange">{{ row.missing }}</span>
              </div>
            </div>
            <TButton v-if="can('warehouse.stock.receive')" @click.stop="put(row, $event)">{{ t('wh.put') }}</TButton>
          </div>
        </template>
      </TDataTable>
    </template>
  </WarehouseFrame>
</template>
