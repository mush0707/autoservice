<script setup lang="ts">
/**
 * Պատվերներ — O1, the list (the approved design D-AS-14): the header's global buttons by importance — «Մատակարարներ»,
 * «Մնացած» (orange, its count — B-REMAIN-1, -2), «Մուտքագրել ինվոյս», the main «Նոր պատվեր» (a tablet folds «Մատակարարներ»
 * into «⋯», a phone «Մուտքագրել ինվոյս» too — B-HEADER-2 as amended); one search (our number, the supplier's, the
 * invoice's — spaces and dashes ignored, the hit marked) and three filters (status with its badges, supplier, scenario —
 * B-FILTER-1, -35) in the URL (B-PAGE-4); newest first, paged by the server. A row opens its order (B-ROW-2); its invoice
 * number is a link to the invoice; its «Մնացած» opens O9 (B-ROW-4). Desktop: eight columns; tablet: four; phone: record
 * rows (B-TABLE-7). States: first empty (no bar — B-STATE-2), nothing found (with «Մաքրել որոնումը»), a refresh keeps the
 * rows, a failed load says so with «Կրկին փորձել» (B-STATE-6, -7). The windows: O7 import, O9 / O10 remaining, O11
 * suppliers; `/orders/remaining` opens O10 at once (its server answer — D-AS-4).
 */
import { computed, onMounted, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { IconClipboardList, IconFileInvoice, IconPlus, IconSearchOff, IconTruck } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import {
  TButton,
  TDataTable,
  TEmptyState,
  TErrorState,
  TFilterBar,
  TMenu,
  TPagination,
  useListQuery,
  useMedia,
  PHONE,
  TABLET,
  afterPress,
  type Column,
  type FilterDef,
  type MenuAction,
} from '@/ui'
import { isModifiedClick, pressNavigate } from '@/ui/navigate'
import { splitHit } from '@/warehouse/logic'
import { useVisitState } from '@/warehouse/useVisitState'
import { STATUSES, STATUS_TONE } from '@/orders/logic'
import StatusBadge from '@/orders/StatusBadge.vue'
import RemainingButton from '@/orders/RemainingButton.vue'
import RemainingModal from '@/orders/RemainingModal.vue'
import type { AttachOrder } from '@/exit/types'
import RemainingAllModal from '@/orders/RemainingAllModal.vue'
import ImportModal from '@/orders/ImportModal.vue'
import SuppliersModal from '@/orders/SuppliersModal.vue'
import { useOrders } from '@/orders/useOrders'
import type { OrderRow, OrderStatus, Paginated, RemainingLine, Scenario, SupplierRow } from '@/orders/types'

const props = defineProps<{
  filters: { q: string; status: OrderStatus | null; supplier: number | null; scenario: number | null }
  orders: Paginated<OrderRow>
  statuses: OrderStatus[]
  scenarios: Scenario[]
  suppliers: SupplierRow[]
  remainingCount: number
  counts: { status: Partial<Record<OrderStatus, number>>; supplier: Record<number, number>; scenario: Record<number, number> }
  /** `/orders/remaining`'s answer (O10): every line not filled, the supplier asked. */
  remaining?: { supplier: number | null; lines: RemainingLine[]; orders?: AttachOrder[] }
}>()
const { t, en, can, statusText } = useOrders()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)

/* ── the list's state in the URL ── */
const defs = computed<FilterDef[]>(() => [
  {
    key: 'status',
    label: t('orders.list.fStatus'),
    options: STATUSES.map((s) => ({ value: s, label: statusText(s), tone: STATUS_TONE[s], count: props.counts.status[s] ?? 0 })),
  },
  {
    key: 'supplier',
    label: t('orders.list.fSupplier'),
    options: props.suppliers.map((s) => ({
      value: String(s.id),
      label: s.is_active ? s.name : t('orders.list.archivedMark', { name: s.name }),
      count: props.counts.supplier[s.id] ?? 0,
    })),
  },
  { key: 'scenario', label: t('orders.list.fScenario'), options: props.scenarios.map((s) => ({ value: String(s.id), label: (en.value && s.name_en) || s.name_hy, count: props.counts.scenario[s.id] ?? 0 })) },
])
const list = useListQuery(() => defs.value, { only: ['orders', 'filters', 'counts', 'remainingCount'] })
const visit = useVisitState('/orders')
const q = computed(() => props.filters.q)
const filtered = computed(() => !!q.value || !!props.filters.status || !!props.filters.supplier || !!props.filters.scenario)
const firstEmpty = computed(() => props.orders.total === 0 && !filtered.value)

/* ── the rows ── */
const rows = computed(() =>
  props.orders.data.map((o) => ({
    ...o,
    key: o.id,
    hitNo: splitHit(o.number, q.value),
    hitSup: splitHit(o.supplier_order_no ?? '', q.value),
    hitInv: splitHit(o.invoice?.number ?? '', q.value),
    scenarioText: (en.value && o.scenario.name_en) || o.scenario.name_hy,
  })),
)
type Row = (typeof rows.value)[number]
const columns = computed<Column<Row>[]>(() =>
  desktop.value
    ? [
        { key: 'number', label: t('orders.list.colOrder'), width: '13%' },
        { key: 'supplier', label: t('orders.list.colSupplier'), width: '19%' },
        { key: 'status', label: t('orders.list.colStatus'), width: '12%' },
        { key: 'supNo', label: t('orders.list.colSupNo'), width: '15%' },
        { key: 'invoice', label: t('orders.list.colInvNo'), width: '15%' },
        { key: 'lines', label: t('orders.list.colLines'), align: 'end', numeric: true, width: '6%' },
        { key: 'date', label: t('orders.list.colDate'), width: '9%' },
        { key: 'rem', label: t('orders.remaining'), align: 'end', width: '11%' },
      ]
    : [
        { key: 'number', label: `${t('orders.list.colOrder')} · ${t('orders.list.colSupplier')}`, width: '34%' },
        { key: 'status', label: t('orders.list.colStatus'), width: '18%' },
        { key: 'numbers', label: t('orders.list.colNumbers'), width: '28%' },
        { key: 'lines', label: t('orders.list.colLines'), align: 'end', width: '20%' },
      ],
)
const open = (r: Row) => router.visit(`/orders/${r.id}`)
/** B-PRESS-10: a modified click on a link inside a row is the browser's; a plain one is the link's own press (B-ROW-4). */
function linkPress(e: MouseEvent, href: string) {
  e.stopPropagation()
  if (isModifiedClick(e)) return
  pressNavigate(e, href)
}
function rowLink(e: MouseEvent) {
  if (isModifiedClick(e)) e.stopPropagation()
  else e.preventDefault()
}
const pageNo = computed({ get: () => props.orders.current_page, set: (n: number) => (list.page.value = n) })
function clearSearch() {
  list.commit({ search: '' })
}
function clearAll() {
  list.commit({ search: '', values: {} })
}

/* ── the windows ── */
const importOpen = ref(false)
const suppliersOpen = ref(false)
const remAllOpen = ref(false)
const remOrderOpen = ref(false)
const remOrder = ref<Row | null>(null)
/** O9 / O10 read the general list (`/orders/remaining`): a partial reload of this page, never its URL (B-BASE-13). */
const remLines = computed<RemainingLine[] | null>(() => props.remaining?.lines ?? null)
/** Its own data state (B-STATE-6, -7): a failed read says so inside the window with «Կրկին փորձել», never a spinner forever. */
const remError = ref(false)
function loadRemaining() {
  remError.value = false
  let ok = false
  router.visit('/orders/remaining', {
    only: ['remaining'],
    preserveState: true,
    preserveScroll: true,
    preserveUrl: true,
    replace: true,
    onSuccess: () => (ok = true),
    onFinish: () => (remError.value = !ok),
  })
}
function openRemAll() {
  remAllOpen.value = true
  loadRemaining()
}
function openRem(r: Row) {
  remOrder.value = r
  remOrderOpen.value = true
  loadRemaining()
}
const remOfOrder = computed(() => (remLines.value ? remLines.value.filter((l) => l.order.id === remOrder.value?.id) : null))
onMounted(() => {
  if (props.remaining) remAllOpen.value = true
})
const newOrder = () => afterPress(() => router.visit('/orders/new'))

const menu = computed<MenuAction[]>(() => [
  ...(phone.value && can('orders.invoices.upload') ? [{ key: 'import', label: t('orders.importInvoice'), icon: IconFileInvoice }] : []),
  ...(can('suppliers.manage') ? [{ key: 'suppliers', label: t('orders.suppliers'), icon: IconTruck }] : []),
])
function onMenu(key: string) {
  if (key === 'import') importOpen.value = true
  if (key === 'suppliers') suppliersOpen.value = true
}
</script>

<template>
  <Head :title="t('orders.title')" />
  <PageHeader :title="t('orders.title')" :crumbs="[{ label: t('nav.home'), to: '/admin' }, { label: t('orders.title') }]">
    <template #actions>
      <TButton v-if="desktop && can('suppliers.manage')" :icon="IconTruck" @click="suppliersOpen = true">{{ t('orders.suppliers') }}</TButton>
      <TMenu v-if="!desktop && menu.length" :actions="menu" :label="t('orders.more')" @select="onMenu" />
      <RemainingButton :count="remainingCount" :hide-zero="false" @open="openRemAll" />
      <TButton v-if="!phone && can('orders.invoices.upload')" :icon="IconFileInvoice" @click="importOpen = true">{{ t('orders.importInvoice') }}</TButton>
      <!-- B-STATE-2: the first empty list's own «Նոր պատվեր» is the only one -->
      <TButton v-if="can('orders.manage') && !firstEmpty" variant="main" :icon="IconPlus" :block="phone" @click="newOrder">{{ t('orders.newOrder') }}</TButton>
    </template>
  </PageHeader>
  <div class="page-body">
    <div class="container-xl">
      <div v-if="firstEmpty && visit.error.value" class="card">
        <TErrorState :title="t('orders.list.errTitle')" :text="t('orders.list.errText')" @retry="visit.retry" />
      </div>
      <div v-else-if="firstEmpty" class="card">
        <TEmptyState :icon="IconClipboardList" :title="t('orders.list.emptyTitle')" :text="t('orders.list.emptyText')">
          <TButton v-if="can('orders.manage')" variant="main" :icon="IconPlus" @click="newOrder">{{ t('orders.newOrder') }}</TButton>
        </TEmptyState>
      </div>
      <template v-else>
        <div class="card mb-0 tb-bar-panel">
          <div class="card-body py-3 d-flex flex-column gap-2">
            <TFilterBar
              v-model:search="list.search.value"
              v-model:values="list.values.value"
              :filters="defs"
              :label="t('orders.list.label')"
              :search-placeholder="t('orders.list.search')"
            />
            <div v-if="q && orders.data.length" class="text-secondary small">{{ t('orders.list.searchedNote') }}</div>
          </div>
        </div>

        <div v-if="visit.error.value && !orders.data.length" class="card mt-3">
          <TErrorState :title="t('orders.list.errTitle')" :text="t('orders.list.errText')" @retry="visit.retry" />
        </div>
        <div v-else-if="!orders.data.length" class="card mt-3">
          <TEmptyState :icon="IconSearchOff" :title="q ? t('orders.list.noneTitle', { q }) : t('orders.list.noneFilterTitle')" :text="t('orders.list.noneText')">
            <TButton v-if="q" @click="clearSearch">{{ t('orders.list.clearSearch') }}</TButton>
            <TButton v-else @click="clearAll">{{ t('ui.clearFilters') }}</TButton>
          </TEmptyState>
        </div>
        <div v-else class="mt-3">
          <TDataTable
            :columns="columns"
            :rows="rows"
            row-key="key"
            :label="t('orders.list.label')"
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
              <a :href="`/orders/${row.id}`" class="font-monospace fw-bold" @click="rowLink">{{ row.hitNo[0] }}<mark v-if="row.hitNo[1]" class="px-0">{{ row.hitNo[1] }}</mark>{{ row.hitNo[2] }}</a>
              <template v-if="desktop"><div class="text-secondary small">{{ row.scenarioText }}</div></template>
              <template v-else>
                <span class="text-secondary small tb-num"> · {{ row.created_at }}</span>
                <div class="small lh-sm" :class="{ 'text-secondary fst-italic': !row.supplier }">{{ row.supplier?.name ?? t('orders.noSupplier') }}</div>
              </template>
            </template>
            <template #cell-supplier="{ row }">
              <span :class="{ 'text-secondary fst-italic': !row.supplier }">{{ row.supplier?.name ?? t('orders.noSupplier') }}</span>
            </template>
            <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
            <template #cell-supNo="{ row }">
              <span class="font-monospace small text-nowrap">
                <template v-if="row.supplier_order_no">{{ row.hitSup[0] }}<mark v-if="row.hitSup[1]" class="px-0">{{ row.hitSup[1] }}</mark>{{ row.hitSup[2] }}</template>
                <span v-else class="text-secondary">—</span>
              </span>
            </template>
            <template #cell-invoice="{ row }">
              <a v-if="row.invoice" :href="`/orders/invoices/${row.invoice.id}`" class="font-monospace small text-nowrap" @click="linkPress($event, `/orders/invoices/${row.invoice.id}`)">{{ row.hitInv[0] }}<mark v-if="row.hitInv[1]" class="px-0">{{ row.hitInv[1] }}</mark>{{ row.hitInv[2] }}</a>
              <span v-else class="text-secondary">—</span>
            </template>
            <template #cell-numbers="{ row }">
              <div class="font-monospace small lh-base">
                <template v-if="row.supplier_order_no">{{ row.hitSup[0] }}<mark v-if="row.hitSup[1]" class="px-0">{{ row.hitSup[1] }}</mark>{{ row.hitSup[2] }}</template>
                <span v-else class="text-secondary">—</span>
              </div>
              <a v-if="row.invoice" :href="`/orders/invoices/${row.invoice.id}`" class="font-monospace small" @click="linkPress($event, `/orders/invoices/${row.invoice.id}`)">{{ row.hitInv[0] }}<mark v-if="row.hitInv[1]" class="px-0">{{ row.hitInv[1] }}</mark>{{ row.hitInv[2] }}</a>
            </template>
            <template #cell-lines="{ row }">
              <span v-if="desktop" class="tb-num">{{ row.lines_count }}</span>
              <div v-else class="d-flex gap-2 align-items-center justify-content-end">
                <span class="tb-num">{{ row.lines_count }}</span>
                <RemainingButton :count="row.remaining_count ?? 0" @open="openRem(row)" />
              </div>
            </template>
            <template #cell-date="{ row }"><span class="tb-num text-secondary text-nowrap">{{ row.created_at }}</span></template>
            <template #cell-rem="{ row }"><RemainingButton :count="row.remaining_count ?? 0" size="sm" @open="openRem(row)" /></template>
            <template #item="{ row }">
              <div class="d-flex gap-2 align-items-center">
                <span class="font-monospace fw-bold fs-3">{{ row.hitNo[0] }}<mark v-if="row.hitNo[1]" class="px-0">{{ row.hitNo[1] }}</mark>{{ row.hitNo[2] }}</span>
                <StatusBadge :status="row.status" />
                <span class="ms-auto text-secondary small tb-num">{{ row.created_at }}</span>
              </div>
              <div :class="{ 'text-secondary fst-italic': !row.supplier }">{{ row.supplier?.name ?? t('orders.noSupplier') }}</div>
              <div class="font-monospace text-secondary small mt-1">
                <template v-if="row.supplier_order_no">{{ row.hitSup[0] }}<mark v-if="row.hitSup[1]" class="px-0">{{ row.hitSup[1] }}</mark>{{ row.hitSup[2] }}</template>
                <template v-else>—</template>
                <template v-if="row.invoice"> · {{ row.hitInv[0] }}<mark v-if="row.hitInv[1]" class="px-0">{{ row.hitInv[1] }}</mark>{{ row.hitInv[2] }}</template>
              </div>
              <div class="d-flex gap-2 align-items-center mt-2">
                <span class="text-secondary small tb-num flex-fill">{{ t('orders.list.linesN', { n: row.lines_count }) }}</span>
                <RemainingButton :count="row.remaining_count ?? 0" @open="openRem(row)" />
              </div>
            </template>
            <template #footer>
              <TPagination v-model:page="pageNo" :pages="orders.last_page" :total="orders.total" :from="orders.from ?? 0" :to="orders.to ?? 0" />
            </template>
          </TDataTable>
        </div>
      </template>
    </div>
  </div>

  <ImportModal v-model:open="importOpen" />
  <SuppliersModal v-model:open="suppliersOpen" :suppliers="suppliers" />
  <RemainingAllModal v-model:open="remAllOpen" :lines="remLines" :supplier="remaining?.supplier ?? null" :orders="remaining?.orders ?? null" :error="remError" @retry="loadRemaining" />
  <RemainingModal v-model:open="remOrderOpen" :number="remOrder?.number ?? ''" :lines="remOfOrder" :error="remError" @retry="loadRemaining" />
</template>
