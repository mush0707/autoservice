<script setup lang="ts">
/**
 * Հաճախորդներ — C1, the list (B-CLIENT-11, the approved design D-AS-41): «Նոր հաճախորդ» the main action (C2's panel); one search over
 * the name, every phone, a plate and a VIN (spaces and dashes ignored, the hit marked — B-CLIENT-9, B-SEARCH-1) and two
 * filters, the kind and the car (with their counts), in the URL (B-PAGE-4, `useListQuery`); «Ակտիվ / Արխիվ N» a segmented
 * choice beside them (B-FILTER-10: active by default, no URL parameter, no chip). Newest first, 25 a page (the server). A
 * row opens the client (B-ROW-1…3): the name (a company's badge, the ՀՎՀՀ), the main phone, the plates as chips or «Մեքենա
 * չկա», the last visit, the open work orders' count — a link to the client's «Տեխսպասարկում» tab (B-ROW-4). Desktop five
 * columns, tablet three, phone record rows (B-TABLE-7). States: first empty (no bar — B-STATE-2), nothing found with
 * «Մաքրել որոնումը», a refresh keeps the rows, a failed load with «Կրկին փորձել» (B-STATE-6, -7).
 */
import { computed, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { IconSearchOff, IconUserPlus, IconUsers } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TBadge, TButton, TDataTable, TEmptyState, TErrorState, TFilterBar, TPagination, TPlate, TSegmented, useListQuery, useMedia, PHONE, TABLET, type Column, type FilterDef } from '@/ui'
import { isModifiedClick, pressNavigate } from '@/ui/navigate'
import { splitHit } from '@/warehouse/logic'
import { useVisitState } from '@/warehouse/useVisitState'
import ClientPanel from '@/clients/ClientPanel.vue'
import { dayOf } from '@/clients/logic'
import { useCs } from '@/clients/useCs'
import type { ClientRow, MakeOption, Paginated } from '@/clients/types'

const props = defineProps<{
  filters: { q: string; kind: 'person' | 'company' | null; car: 'with' | 'without' | null; archived: boolean }
  clients: Paginated<ClientRow>
  makes: MakeOption[]
  counts: { kind: Partial<Record<'person' | 'company', number>>; car: { with: number; without: number }; archived: number }
}>()
const { t, can } = useCs()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)

/* ── the list's state in the URL ── */
const shownDefs = computed<FilterDef[]>(() => [
  {
    key: 'kind',
    label: t('cs.clients.fKind'),
    options: [
      { value: 'person', label: t('cs.clients.person'), count: props.counts.kind.person ?? 0 },
      { value: 'company', label: t('cs.clients.company'), count: props.counts.kind.company ?? 0 },
    ],
  },
  {
    key: 'car',
    label: t('cs.clients.fCar'),
    options: [
      { value: 'with', label: t('cs.clients.withCar'), count: props.counts.car.with },
      { value: 'without', label: t('cs.clients.withoutCar'), count: props.counts.car.without },
    ],
  },
])
/** «Արխիվ» lives in the URL with the others (`archived=1`), drawn as the segmented choice, not as a chip (B-FILTER-10). */
const defs = computed<FilterDef[]>(() => [...shownDefs.value, { key: 'archived', label: t('cs.clients.archive'), options: [{ value: '1', label: t('cs.clients.archive') }] }])
const list = useListQuery(() => defs.value, { only: ['clients', 'filters', 'counts'] })
const visit = useVisitState('/clients')
const shownValues = computed({
  get: () => ({ kind: list.values.value.kind ?? [], car: list.values.value.car ?? [] }),
  set: (v: Record<string, string[]>) => list.commit({ values: { ...v, archived: list.values.value.archived ?? [] } }),
})
const arch = computed({
  get: () => (list.values.value.archived?.[0] === '1' ? 'archived' : 'active'),
  set: (v: string) => list.commit({ values: { ...list.values.value, archived: v === 'archived' ? ['1'] : [] } }),
})
const archOptions = computed(() => [
  { value: 'active', label: t('cs.clients.active') },
  { value: 'archived', label: t('cs.clients.archive'), count: props.counts.archived },
])
const q = computed(() => props.filters.q)
const filtered = computed(() => !!q.value || !!props.filters.kind || !!props.filters.car || props.filters.archived)
/** First empty only with nobody archived either: «Արխիվ N» stays reachable (B-STATE-2, B-CLIENT-11). */
const firstEmpty = computed(() => props.clients.total === 0 && !filtered.value && !props.counts.archived)

/* ── the rows ── */
const rows = computed(() =>
  props.clients.data.map((c) => ({
    ...c,
    key: c.id,
    hitName: splitHit(c.name, q.value),
    hitPhone: splitHit(c.phone ?? '', q.value),
    lastDay: c.last_visit ? dayOf(c.last_visit) : '—',
  })),
)
type Row = (typeof rows.value)[number]
const columns = computed<Column<Row>[]>(() =>
  desktop.value
    ? [
        { key: 'name', label: t('cs.clients.colClient'), width: '28%' },
        { key: 'phone', label: t('cs.clients.colPhone'), width: '17%' },
        { key: 'cars', label: t('cs.clients.colCars'), width: '27%' },
        { key: 'last', label: t('cs.clients.colLastVisit'), width: '12%' },
        { key: 'open', label: t('cs.clients.colOpenWo'), width: '16%' },
      ]
    : [
        { key: 'name', label: `${t('cs.clients.colClient')} · ${t('cs.clients.colPhone')}`, width: '44%' },
        { key: 'cars', label: t('cs.clients.colCars'), width: '36%' },
        { key: 'open', label: t('cs.clients.colOpenWo'), width: '20%' },
      ],
)
const open = (r: Row) => router.visit(`/clients/${r.id}`)
function rowLink(e: MouseEvent) {
  if (isModifiedClick(e)) e.stopPropagation()
  else e.preventDefault()
}
/** The open count links to the client's «Տեխսպասարկում» tab (B-ROW-4: its own press, not the row's). */
const openHref = (r: Row) => `/clients/${r.id}?tab=wos`
function openPress(e: MouseEvent, r: Row) {
  e.stopPropagation()
  if (isModifiedClick(e)) return
  pressNavigate(e, openHref(r))
}
const pageNo = computed({ get: () => props.clients.current_page, set: (n: number) => (list.page.value = n) })
const clearSearch = () => list.commit({ search: '' })
const clearAll = () => list.commit({ search: '', values: {} })

/* ── C2: a saved client opens its page (B-FORM-7) ── */
const panelOpen = ref(false)
const onSaved = (s: { id: number }) => router.visit(`/clients/${s.id}`)
const noneTitle = computed(() => (q.value ? t('cs.clients.noneTitle', { q: q.value }) : props.filters.archived && !props.filters.kind && !props.filters.car ? t('cs.clients.noneArchived') : t('cs.clients.noneFilterTitle')))
</script>

<template>
  <Head :title="t('cs.clients.title')" />
  <PageHeader :title="t('cs.clients.title')" :crumbs="[{ label: t('nav.home'), to: '/admin' }, { label: t('cs.clients.title') }]">
    <template #actions>
      <!-- B-STATE-2: the first empty list's own «Նոր հաճախորդ» is the only one -->
      <TButton v-if="can('clients.manage') && !firstEmpty" variant="main" :icon="IconUserPlus" :block="phone" @click="panelOpen = true">{{ t('cs.clients.newClient') }}</TButton>
    </template>
  </PageHeader>
  <div class="page-body">
    <div class="container-xl">
      <div v-if="firstEmpty && visit.error.value" class="card">
        <TErrorState :title="t('cs.clients.errTitle')" :text="t('cs.clients.errText')" @retry="visit.retry" />
      </div>
      <div v-else-if="firstEmpty" class="card">
        <TEmptyState :icon="IconUsers" :title="t('cs.clients.emptyTitle')" :text="t('cs.clients.emptyText')">
          <TButton v-if="can('clients.manage')" variant="main" :icon="IconUserPlus" @click="panelOpen = true">{{ t('cs.clients.newClient') }}</TButton>
        </TEmptyState>
      </div>
      <template v-else>
        <div class="card mb-0 tb-bar-panel">
          <div class="card-body py-3 d-flex flex-column gap-2">
            <div class="d-flex flex-wrap gap-2 align-items-start">
              <TFilterBar
                v-model:search="list.search.value"
                v-model:values="shownValues"
                class="flex-fill min-w-0"
                :filters="shownDefs"
                :label="t('cs.clients.label')"
                :search-placeholder="t('cs.clients.search')"
              />
              <TSegmented v-model="arch" :options="archOptions" :label="t('cs.clients.archFilter')" :class="{ 'w-100': phone }" />
            </div>
            <div v-if="q && clients.data.length" class="text-secondary small">{{ t('cs.clients.searchedNote') }}</div>
          </div>
        </div>

        <div v-if="visit.error.value && !clients.data.length" class="card mt-3">
          <TErrorState :title="t('cs.clients.errTitle')" :text="t('cs.clients.errText')" @retry="visit.retry" />
        </div>
        <div v-else-if="!clients.data.length" class="card mt-3">
          <TEmptyState :icon="IconSearchOff" :title="noneTitle" :text="q ? t('cs.clients.noneText') : undefined">
            <TButton v-if="q" @click="clearSearch">{{ t('cs.clients.clearSearch') }}</TButton>
            <TButton v-else @click="clearAll">{{ t('ui.clearFilters') }}</TButton>
          </TEmptyState>
        </div>
        <div v-else class="mt-3">
          <TDataTable
            :columns="columns"
            :rows="rows"
            row-key="key"
            :label="t('cs.clients.label')"
            :searchable="false"
            clickable
            server-paged
            :stacked="phone"
            :loading="visit.loading.value"
            :error="visit.error.value"
            :row-class="(r: Row) => (r.is_archived ? 'tb-row-archived' : undefined)"
            @row-click="open"
            @retry="visit.retry"
          >
            <template #cell-name="{ row }">
              <a :href="`/clients/${row.id}`" class="fw-medium" @click="rowLink">{{ row.hitName[0] }}<mark v-if="row.hitName[1]" class="px-0">{{ row.hitName[1] }}</mark>{{ row.hitName[2] }}</a>
              <TBadge v-if="row.kind === 'company'" tone="azure" class="ms-1">{{ t('cs.clients.company') }}</TBadge>
              <TBadge v-if="row.is_archived" class="ms-1">{{ t('cs.clients.archivedOne') }}</TBadge>
              <div v-if="desktop && row.tax_number" class="text-secondary font-monospace small">{{ t('cs.clients.tinShort') }} {{ row.tax_number }}</div>
              <div v-if="!desktop" class="tb-num text-secondary small">
                {{ row.hitPhone[0] }}<mark v-if="row.hitPhone[1]" class="px-0">{{ row.hitPhone[1] }}</mark>{{ row.hitPhone[2] }} · {{ row.lastDay }}
              </div>
            </template>
            <template #cell-phone="{ row }">
              <span class="tb-num text-nowrap">{{ row.hitPhone[0] }}<mark v-if="row.hitPhone[1]" class="px-0">{{ row.hitPhone[1] }}</mark>{{ row.hitPhone[2] }}</span>
            </template>
            <template #cell-cars="{ row }">
              <div class="tb-plates">
                <TPlate v-for="c in row.cars" :key="c.id" :plate="c.plate" :hit="q" />
                <span v-if="!row.cars.length" class="text-secondary">{{ t('cs.clients.noCar') }}</span>
              </div>
            </template>
            <template #cell-last="{ row }"><span class="tb-num text-secondary text-nowrap">{{ row.lastDay }}</span></template>
            <template #cell-open="{ row }">
              <a v-if="row.open_count" :href="openHref(row)" class="fw-medium tb-num" @click="openPress($event, row)">{{ row.open_count }}</a>
              <span v-else class="text-secondary">—</span>
            </template>
            <template #item="{ row }">
              <div class="d-flex gap-2 align-items-center flex-wrap">
                <span class="fw-medium fs-3">{{ row.hitName[0] }}<mark v-if="row.hitName[1]" class="px-0">{{ row.hitName[1] }}</mark>{{ row.hitName[2] }}</span>
                <TBadge v-if="row.kind === 'company'" tone="azure">{{ t('cs.clients.company') }}</TBadge>
                <TBadge v-if="row.is_archived">{{ t('cs.clients.archivedOne') }}</TBadge>
              </div>
              <div class="tb-num text-secondary small">{{ row.hitPhone[0] }}<mark v-if="row.hitPhone[1]" class="px-0">{{ row.hitPhone[1] }}</mark>{{ row.hitPhone[2] }} · {{ row.lastDay }}</div>
              <div class="d-flex gap-2 align-items-center mt-2">
                <div class="tb-plates flex-fill">
                  <TPlate v-for="c in row.cars" :key="c.id" :plate="c.plate" :hit="q" />
                  <span v-if="!row.cars.length" class="text-secondary small">{{ t('cs.clients.noCar') }}</span>
                </div>
                <a v-if="row.open_count" :href="openHref(row)" class="small fw-medium text-nowrap" @click="openPress($event, row)">{{ t('cs.clients.openWos') }} · {{ row.open_count }}</a>
              </div>
            </template>
            <template #footer>
              <TPagination v-model:page="pageNo" :pages="clients.last_page" :total="clients.total" :from="clients.from ?? 0" :to="clients.to ?? 0" />
            </template>
          </TDataTable>
        </div>
      </template>
    </div>
  </div>

  <ClientPanel v-model:open="panelOpen" :makes="makes" @saved="onSaved" />
</template>
