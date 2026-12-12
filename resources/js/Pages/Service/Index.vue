<script setup lang="ts">
/**
 * Տեխսպասարկում — S1, the list (B-WORK-17, the approved design D-AS-41, B-WORK-14): «Ծառայությունների ցանկ» (S9's window) and the main
 * «Նոր տեխսպասարկում» (S2's page); a phone folds the library into «⋯» (B-HEADER-2). One search over the number, the client,
 * a phone, a plate, a VIN (the hit marked) and two filters — the status (its badges — B-FILTER-35) and the parts' state
 * («Սպասում է պահեստին», «Պակաս կա»), with their counts — in the URL (B-PAGE-4). Open ones first, then newest, 25 a page
 * (the server). A row opens its work order (B-ROW-1…3): the number, the client, the car (model and plate), the status
 * with the parts' flags, the total (a cancelled one «—»), the date. Desktop six columns, tablet four, phone record rows
 * (B-TABLE-7). States as C1's (B-STATE-2, -6, -7).
 */
import { computed, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { IconListDetails, IconPlus, IconSearchOff, IconTool } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TBadge, TButton, TDataTable, TEmptyState, TErrorState, TFilterBar, TMenu, TPagination, TPlate, useListQuery, useMedia, PHONE, TABLET, afterPress, type Column, type FilterDef, type MenuAction } from '@/ui'
import { isModifiedClick } from '@/ui/navigate'
import { splitHit } from '@/warehouse/logic'
import { useVisitState } from '@/warehouse/useVisitState'
import StatusBadge from '@/service/StatusBadge.vue'
import LibraryModal from '@/service/LibraryModal.vue'
import { WO_STATUSES, WO_TONE, carTitle, dayOf } from '@/clients/logic'
import { useCs } from '@/clients/useCs'
import type { LibGroup, Paginated, ServiceRow, WoStatus } from '@/clients/types'

const props = defineProps<{
  filters: { q: string; status: WoStatus | null; parts: 'waiting' | 'missing' | null }
  workOrders: Paginated<ServiceRow>
  statuses: WoStatus[]
  library: LibGroup[]
  counts: { status: Partial<Record<WoStatus, number>>; parts: { waiting: number; missing: number } }
}>()
const { t, can, statusText, dram } = useCs()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)

const defs = computed<FilterDef[]>(() => [
  { key: 'status', label: t('cs.service.fStatus'), options: WO_STATUSES.map((s) => ({ value: s, label: statusText(s), tone: WO_TONE[s], count: props.counts.status[s] ?? 0 })) },
  {
    key: 'parts',
    label: t('cs.service.fParts'),
    options: [
      { value: 'waiting', label: t('cs.service.waiting'), tone: 'yellow', count: props.counts.parts.waiting },
      { value: 'missing', label: t('cs.service.missing'), tone: 'orange', count: props.counts.parts.missing },
    ],
  },
])
const list = useListQuery(() => defs.value, { only: ['workOrders', 'filters', 'counts'] })
const visit = useVisitState('/service')
const q = computed(() => props.filters.q)
const filtered = computed(() => !!q.value || !!props.filters.status || !!props.filters.parts)
const firstEmpty = computed(() => props.workOrders.total === 0 && !filtered.value)

const rows = computed(() =>
  props.workOrders.data.map((w) => ({
    ...w,
    key: w.id,
    hitNo: splitHit(w.number, q.value),
    hitName: splitHit(w.client.name, q.value),
    model: carTitle(w.car),
    day: dayOf(w.at),
    totalText: w.status === 'cancelled' ? '—' : dram(w.total),
  })),
)
type Row = (typeof rows.value)[number]
const columns = computed<Column<Row>[]>(() =>
  desktop.value
    ? [
        { key: 'number', label: t('cs.service.colNo'), width: '10%' },
        { key: 'client', label: t('cs.service.colClient'), width: '21%' },
        { key: 'car', label: t('cs.service.colCar'), width: '22%' },
        { key: 'status', label: t('cs.service.colStatus'), width: '25%' },
        { key: 'total', label: t('cs.service.colTotal'), align: 'end', numeric: true, width: '12%' },
        { key: 'date', label: t('cs.service.colDate'), width: '10%' },
      ]
    : [
        { key: 'number', label: t('cs.service.colNo'), width: '17%' },
        { key: 'client', label: `${t('cs.service.colClient')} · ${t('cs.service.colCar')}`, width: '38%' },
        { key: 'status', label: t('cs.service.colStatus'), width: '27%' },
        { key: 'total', label: t('cs.service.colTotal'), align: 'end', numeric: true, width: '18%' },
      ],
)
const open = (r: Row) => router.visit(`/service/${r.id}`)
function rowLink(e: MouseEvent) {
  if (isModifiedClick(e)) e.stopPropagation()
  else e.preventDefault()
}
const pageNo = computed({ get: () => props.workOrders.current_page, set: (n: number) => (list.page.value = n) })
const clearSearch = () => list.commit({ search: '' })
const clearAll = () => list.commit({ search: '', values: {} })

const libOpen = ref(false)
const canLib = computed(() => can('services.manage'))
const newWo = () => afterPress(() => router.visit('/service/new'))
const menu = computed<MenuAction[]>(() => (canLib.value ? [{ key: 'lib', label: t('cs.service.library'), icon: IconListDetails }] : []))
</script>

<template>
  <Head :title="t('cs.service.title')" />
  <PageHeader :title="t('cs.service.title')" :crumbs="[{ label: t('nav.home'), to: '/admin' }, { label: t('cs.service.title') }]">
    <template #actions>
      <TButton v-if="!phone && canLib" :icon="IconListDetails" @click="libOpen = true">{{ t('cs.service.library') }}</TButton>
      <TMenu v-if="phone && menu.length" :actions="menu" :label="t('cs.service.more')" @select="libOpen = true" />
      <!-- B-STATE-2: the first empty list's own «Նոր տեխսպասարկում» is the only one -->
      <TButton v-if="can('service.manage') && !firstEmpty" variant="main" :icon="IconPlus" :class="{ 'flex-fill': phone }" @click="newWo">{{ t('cs.service.newWo') }}</TButton>
    </template>
  </PageHeader>
  <div class="page-body">
    <div class="container-xl">
      <div v-if="firstEmpty && visit.error.value" class="card">
        <TErrorState :title="t('cs.service.errTitle')" :text="t('cs.clients.errText')" @retry="visit.retry" />
      </div>
      <div v-else-if="firstEmpty" class="card">
        <TEmptyState :icon="IconTool" :title="t('cs.service.emptyTitle')" :text="t('cs.service.emptyText')">
          <TButton v-if="can('service.manage')" variant="main" :icon="IconPlus" @click="newWo">{{ t('cs.service.newWo') }}</TButton>
        </TEmptyState>
      </div>
      <template v-else>
        <div class="card mb-0 tb-bar-panel">
          <div class="card-body py-3 d-flex flex-column gap-2">
            <TFilterBar v-model:search="list.search.value" v-model:values="list.values.value" :filters="defs" :label="t('cs.service.label')" :search-placeholder="t('cs.service.search')" />
            <div class="text-secondary small">{{ q && workOrders.data.length ? t('cs.service.searchedNote') : t('cs.service.sortNote') }}</div>
          </div>
        </div>

        <div v-if="visit.error.value && !workOrders.data.length" class="card mt-3">
          <TErrorState :title="t('cs.service.errTitle')" :text="t('cs.clients.errText')" @retry="visit.retry" />
        </div>
        <div v-else-if="!workOrders.data.length" class="card mt-3">
          <TEmptyState :icon="IconSearchOff" :title="q ? t('cs.service.noneTitle', { q }) : t('cs.service.noneFilterTitle')" :text="q ? t('cs.service.noneText') : undefined">
            <TButton v-if="q" @click="clearSearch">{{ t('cs.clients.clearSearch') }}</TButton>
            <TButton v-else @click="clearAll">{{ t('ui.clearFilters') }}</TButton>
          </TEmptyState>
        </div>
        <div v-else class="mt-3">
          <TDataTable
            :columns="columns"
            :rows="rows"
            row-key="key"
            :label="t('cs.service.label')"
            :searchable="false"
            clickable
            server-paged
            :stacked="phone"
            :loading="visit.loading.value"
            :error="visit.error.value"
            @row-click="open"
            @retry="visit.retry"
          >
            <template #cell-number="{ row }">
              <a :href="`/service/${row.id}`" class="font-monospace fw-bold text-nowrap" @click="rowLink">{{ row.hitNo[0] }}<mark v-if="row.hitNo[1]" class="px-0">{{ row.hitNo[1] }}</mark>{{ row.hitNo[2] }}</a>
              <div v-if="!desktop" class="tb-num text-secondary small">{{ row.day }}</div>
            </template>
            <template #cell-client="{ row }">
              <div class="lh-sm">{{ row.hitName[0] }}<mark v-if="row.hitName[1]" class="px-0">{{ row.hitName[1] }}</mark>{{ row.hitName[2] }}</div>
              <div v-if="!desktop" class="d-flex flex-wrap gap-2 align-items-center mt-1"><span class="text-secondary small">{{ row.model }}</span><TPlate :plate="row.car.plate" :hit="q" /></div>
            </template>
            <template #cell-car="{ row }">
              <div class="d-flex flex-wrap gap-2 align-items-center"><span>{{ row.model }}</span><TPlate :plate="row.car.plate" :hit="q" /></div>
            </template>
            <template #cell-status="{ row }">
              <div class="d-flex flex-wrap gap-1 align-items-center" :class="{ 'flex-column align-items-start': !desktop }">
                <StatusBadge :status="row.status" />
                <TBadge v-if="row.waiting" tone="yellow">{{ t('cs.service.waiting') }}</TBadge>
                <TBadge v-if="row.missing" tone="orange">{{ t('cs.service.missing') }}</TBadge>
              </div>
            </template>
            <template #cell-total="{ row }"><span class="fw-medium text-nowrap">{{ row.totalText }}</span></template>
            <template #cell-date="{ row }"><span class="tb-num text-secondary text-nowrap">{{ row.day }}</span></template>
            <template #item="{ row }">
              <div class="d-flex gap-2 align-items-center">
                <span class="font-monospace fw-bold fs-3">{{ row.hitNo[0] }}<mark v-if="row.hitNo[1]" class="px-0">{{ row.hitNo[1] }}</mark>{{ row.hitNo[2] }}</span>
                <StatusBadge :status="row.status" />
                <span class="ms-auto tb-num fw-medium text-nowrap">{{ row.totalText }}</span>
              </div>
              <div>{{ row.hitName[0] }}<mark v-if="row.hitName[1]" class="px-0">{{ row.hitName[1] }}</mark>{{ row.hitName[2] }}</div>
              <div class="d-flex flex-wrap gap-2 align-items-center mt-1">
                <span class="text-secondary small">{{ row.model }}</span><TPlate :plate="row.car.plate" :hit="q" />
                <span class="ms-auto tb-num text-secondary small">{{ row.day }}</span>
              </div>
              <div v-if="row.waiting || row.missing" class="d-flex flex-wrap gap-1 mt-2">
                <TBadge v-if="row.waiting" tone="yellow">{{ t('cs.service.waiting') }}</TBadge>
                <TBadge v-if="row.missing" tone="orange">{{ t('cs.service.missing') }}</TBadge>
              </div>
            </template>
            <template #footer>
              <TPagination v-model:page="pageNo" :pages="workOrders.last_page" :total="workOrders.total" :from="workOrders.from ?? 0" :to="workOrders.to ?? 0" />
            </template>
          </TDataTable>
        </div>
      </template>
    </div>
  </div>

  <LibraryModal v-if="canLib" v-model:open="libOpen" :library="library" />
</template>
