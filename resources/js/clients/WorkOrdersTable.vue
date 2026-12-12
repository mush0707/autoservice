<script setup lang="ts">
/**
 * The work orders of a client (C3's «Տեխսպասարկում» tab — B-CLIENT-13) or of a car (C6's service book — B-CAR-11, the approved design D-AS-41):
 * newest first, each with its number and date, the car (`showCar`), the mileage at arrival, the works (desktop), its status
 * and total (a cancelled one «—»). A row opens its work order (B-ROW-1…3); a phone shows record rows (B-TABLE-7).
 */
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { TDataTable, TPlate, useMedia, PHONE, TABLET, type Column } from '@/ui'
import { isModifiedClick } from '@/ui/navigate'
import StatusBadge from '@/service/StatusBadge.vue'
import { dayOf, fmtWhole } from './logic'
import { useCs } from './useCs'
import type { WoRow } from './types'

const props = withDefaults(defineProps<{ rows: WoRow[]; title: string; sub?: string; showCar?: boolean }>(), { sub: undefined, showCar: false })
const { t, dram, can } = useCs()
/** A row opens its work order only for one who may see it (`service.view`). */
const canOpen = computed(() => can('service.view'))
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)

const items = computed(() => props.rows.map((r) => ({ ...r, key: r.id, day: dayOf(r.at), km: `${fmtWhole(r.mileage)} ${t('cs.clients.km')}`, worksText: r.works.join(', '), totalText: r.status === 'cancelled' ? '—' : dram(r.total) })))
type Item = (typeof items.value)[number]
const columns = computed<Column<Item>[]>(() => [
  { key: 'number', label: t('cs.clients.colNo') },
  ...(props.showCar ? [{ key: 'car', label: t('cs.clients.colCar') }] : []),
  { key: 'km', label: t('cs.clients.colKm'), align: 'end' as const, numeric: true },
  ...(desktop.value || !props.showCar ? [{ key: 'works', label: t('cs.clients.colWorks') }] : []),
  { key: 'status', label: t('cs.clients.colStatus') },
  { key: 'total', label: t('cs.clients.colTotal'), align: 'end' as const, numeric: true },
])
const open = (r: Item) => router.visit(`/service/${r.id}`)
function rowLink(e: MouseEvent) {
  if (isModifiedClick(e)) e.stopPropagation()
  else e.preventDefault()
}
</script>

<template>
  <TDataTable
    :columns="columns"
    :rows="items"
    row-key="key"
    :label="title"
    :searchable="false"
    server-paged
    :clickable="canOpen"
    :stacked="phone"
    :empty-title="t('cs.clients.noWos')"
    :empty-text="t('cs.clients.noWosText')"
    @row-click="open"
  >
    <template #header>
      <h3 class="card-title flex-fill">{{ title }}</h3>
      <span v-if="sub" class="text-secondary small">{{ sub }}</span>
    </template>
    <template #cell-number="{ row }">
      <a v-if="canOpen" :href="`/service/${row.id}`" class="font-monospace fw-bold" @click="rowLink">{{ row.number }}</a>
      <span v-else class="font-monospace fw-bold">{{ row.number }}</span>
      <div class="text-secondary small tb-num">{{ row.day }}</div>
    </template>
    <template #cell-car="{ row }">
      <div class="d-flex flex-wrap gap-2 align-items-center"><span>{{ row.car?.model }}</span><TPlate :plate="row.car?.plate ?? null" /></div>
    </template>
    <template #cell-km="{ row }"><span class="text-nowrap">{{ row.km }}</span></template>
    <template #cell-works="{ row }"><span class="text-secondary small lh-sm">{{ row.worksText || '—' }}</span></template>
    <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
    <template #cell-total="{ row }"><span class="fw-medium text-nowrap">{{ row.totalText }}</span></template>
    <template #item="{ row }">
      <div class="d-flex gap-2 align-items-center">
        <span class="font-monospace fw-bold">{{ row.number }}</span>
        <StatusBadge :status="row.status" />
        <span class="ms-auto tb-num fw-medium text-nowrap">{{ row.totalText }}</span>
      </div>
      <div class="text-secondary small tb-num">{{ row.day }} · {{ row.km }}</div>
      <div v-if="showCar && row.car" class="d-flex gap-2 align-items-center mt-1"><span class="small">{{ row.car.model }}</span><TPlate :plate="row.car.plate" /></div>
      <div v-if="row.worksText" class="text-secondary small mt-1">{{ row.worksText }}</div>
    </template>
  </TDataTable>
</template>
