<script setup lang="ts">
/**
 * Պահեստ › Ելք — W1 (B-EXIT-18, -1, the approved design D-AS-41): a tab of the warehouse's frame («Ելք» with the requests waiting).
 * The header: «Դուրս գրել» and the main «Նոր վաճառք» (a phone folds the first into «⋯» — B-HEADER-2). Three tabs in the URL
 * (`?tab=`, B-TABS-3) — Հարցումներ (its count in orange, the word and the count never touching — G-UX-30) · Վաճառք ·
 * Դուրսգրում; a phone picks them in a select. Հարցումներ: oldest first, each with its work order and when, the car, the part,
 * asked, the free total (orange when short, red at 0) and «Պատասխանել» (W2). Վաճառք: the sales and returns in one list,
 * newest first — a row opens the sale's window (a return its sale's). Դուրսգրում: the orders' damaged items with «Դուրս գրել»
 * (W5 fixed on them), then the write-offs with their reason (and note). 25 a page; desktop tables, phone record rows
 * (B-TABLE-7). `?sale=` on arrival opens that sale's window (a link from S8, C3 or a part's page — B-EXIT-16).
 */
import { computed, onMounted, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { IconCircleCheck, IconInbox, IconReceipt, IconTrashX } from '@tabler/icons-vue'
import { TBadge, TButton, TDataTable, TEmptyState, TMenu, TPagination, TPlate, TSelect, TTabs, useMedia, useToasts, PHONE, TABLET, afterPress, type Column, type MenuAction, type TabItem } from '@/ui'
import WarehouseFrame from '@/warehouse/WarehouseFrame.vue'
import { useVisitState } from '@/warehouse/useVisitState'
import { toMilli } from '@/warehouse/logic'
import { useCs } from '@/clients/useCs'
import AnswerModal from '@/exit/AnswerModal.vue'
import SaleModal from '@/exit/SaleModal.vue'
import SaleViewModal from '@/exit/SaleViewModal.vue'
import WriteOffModal from '@/exit/WriteOffModal.vue'
import ClientPanel from '@/clients/ClientPanel.vue'
import { feedKey, saleHref, writeOffNo } from '@/exit/logic'
import { reloadProp } from '@/exit/reload'
import type { DamagedRow, ExRequest, ExitProps, ExitTab, FeedRow, SaleView } from '@/exit/types'

const props = defineProps<ExitProps>()
const { t, name, qty, dram, carTitle, can } = useCs()
const page = usePage()
const toasts = useToasts()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)
const visit = useVisitState('/warehouse/exit')
const lit = ref<number[]>([])

/* ── the tabs, in the URL (B-TABS-3) ── */
const TABS: ExitTab[] = ['requests', 'sales', 'write-offs']
const tabs = computed<TabItem[]>(() =>
  TABS.map((k) => ({ key: k, label: t(`ex.tabs.${k}`), ...(k === 'requests' && props.counts.requests > 0 ? { count: props.counts.requests, alert: true } : {}) })),
)
const tabOptions = computed(() => tabs.value.map((x) => ({ value: x.key, label: x.count ? `${x.label} · ${x.count}` : x.label })))
const tabModel = computed({
  get: () => props.tab as string,
  set: (v: string) => v !== props.tab && afterPress(() => router.get('/warehouse/exit', v === 'requests' ? {} : { tab: v }, { preserveScroll: false })),
})
const pageOf = (p: { current_page: number } | null, key = 'page') =>
  computed({ get: () => p?.current_page ?? 1, set: (n: number) => router.get('/warehouse/exit', { ...(props.tab === 'requests' ? {} : { tab: props.tab }), [key]: n }, { preserveScroll: true }) })

/* ── Հարցումներ ── */
const reqRows = computed(() => (props.requests?.data ?? []).map((r) => {
  const free = toMilli(r.free) ?? 0
  return { ...r, key: r.id, model: carTitle(r.car), freeCls: free === 0 ? 'text-red fw-bold' : free < (toMilli(r.quantity) ?? 0) ? 'text-orange fw-bold' : '' }
}))
type ReqRow = (typeof reqRows.value)[number]
const reqCols = computed<Column<ReqRow>[]>(() => [
  { key: 'wo', label: t('ex.colWo'), width: desktop.value ? '15%' : '22%' },
  ...(desktop.value ? [{ key: 'car', label: t('ex.colCar'), width: '21%' }] : []),
  { key: 'part', label: t('ex.colPart'), width: desktop.value ? '30%' : '38%' },
  { key: 'asked', label: t('ex.colAsked'), align: 'end', numeric: true, width: '9%' },
  { key: 'free', label: t('ex.colFree'), align: 'end', numeric: true, width: '9%' },
  { key: 'act', label: '', align: 'end', width: '16%' },
])
const answering = ref<ExRequest | null>(null)
const accOpen = ref(false)
function answer(r: ExRequest) {
  answering.value = r
  accOpen.value = true
}
const reqPage = pageOf(props.requests)

/* ── Վաճառք ── */
const feedRows = computed(() => (props.feed?.data ?? []).map((r) => ({ ...r, key: feedKey(r) })))
type FeedRowK = (typeof feedRows.value)[number]
const feedCols = computed<Column<FeedRowK>[]>(() => [
  { key: 'no', label: t('ex.colNo'), width: '14%' },
  { key: 'client', label: t('ex.colClient'), width: '25%' },
  { key: 'source', label: t('ex.colSource'), width: '27%' },
  { key: 'amount', label: t('ex.colAmount'), align: 'end', numeric: true, width: '16%' },
  { key: 'state', label: t('ex.colState'), width: '18%' },
])
const sourceOf = (r: FeedRow) => (r.kind === 'return' ? t('ex.returnOf', { number: r.sale.number }) : r.work_order ? [r.work_order.number, r.plate].filter(Boolean).join(' · ') : t('ex.direct'))
const saleIdOf = (r: FeedRow) => (r.kind === 'return' ? r.sale.id : r.id)
const feedPage = pageOf(props.feed)

/* ── Դուրսգրում ── */
const wfRows = computed(() => (props.writeOffs?.data ?? []).map((w) => ({ ...w, key: w.id, no: writeOffNo(w.id) })))
type WfRowK = (typeof wfRows.value)[number]
const wfCols = computed<Column<WfRowK>[]>(() => [
  { key: 'no', label: t('ex.colNo'), width: '13%' },
  { key: 'part', label: t('ex.colPart'), width: '31%' },
  { key: 'place', label: t('ex.colPlace'), width: '15%' },
  { key: 'qty', label: t('ex.colQty'), align: 'end', numeric: true, width: '10%' },
  { key: 'reason', label: t('ex.colReason'), width: '31%' },
])
const REASON_TONE = { damaged: 'red', lost: 'orange', internal_use: 'blue', other: 'gray' } as const
const wfPage = pageOf(props.writeOffs)
const damagedFor = ref<DamagedRow | null>(null)
const wfOpen = ref(false)
function writeOff(d: DamagedRow | null) {
  damagedFor.value = d
  wfOpen.value = true
}
function wrote(id: number) {
  if (props.tab !== 'write-offs') router.get('/warehouse/exit', { tab: 'write-offs' })
  else lit.value = [id]
}

/* ── the sale's window (W4 inside it) ── */
const svOpen = ref(false)
const svSale = ref<SaleView | null>(null)
const svLoading = ref(false)
let saleSeq = 0
async function openSale(id: number) {
  const mine = ++saleSeq
  svSale.value = props.sale && props.sale.id === id ? props.sale : null
  svOpen.value = true
  svLoading.value = true
  const got = await reloadProp<SaleView>('sale', { sale: id })
  // B-SEARCH-10: only the answer to the sale asked last, and only while its window is open
  if (mine !== saleSeq) return
  svLoading.value = false
  if (svOpen.value && (!got || got.id === id)) svSale.value = got
}
/* B-TOAST-10: a toast's action may outlive this page instance (a tab change remounts it) — it opens the sale by its link */
const openSaleLink = (id: number) => router.visit(saleHref(id))
function returned(saleId: number, number: string, sum: number) {
  toasts.withAction('success', t('ex.rt.done', { number, sum: dram(sum) }), { label: t('ex.rt.openSale'), run: () => openSaleLink(saleId) })
}

/* ── W3 and C2 in place: the sale window closes, the panel opens, the window comes back with the client (B-MODAL-10) ── */
const saleOpen = ref(false)
const saleResume = ref(false)
const salePreset = ref<{ id: number; name: string; kind: 'person' | 'company'; phone: string | null } | null>(null)
const panelOpen = ref(false)
const panelName = ref('')
function newSale() {
  saleResume.value = false
  salePreset.value = null
  saleOpen.value = true
}
function newClient(q: string) {
  panelName.value = q
  saleOpen.value = false
  panelOpen.value = true
}
function clientMade(c: { id: number; name: string; kind: 'person' | 'company'; phone: string | null }) {
  salePreset.value = c
  saleResume.value = true
  saleOpen.value = true
}
function panelClosed(o: boolean) {
  panelOpen.value = o
  if (!o && !saleOpen.value) {
    // a panel closed without a save: the sale comes back as it was
    saleResume.value = true
    salePreset.value = null
    saleOpen.value = true
  }
}
function sold(id: number, number: string) {
  toasts.withAction('success', t('ex.sl.saved', { number }), { label: t('ex.sl.open'), run: () => openSaleLink(id) })
  if (props.tab !== 'sales') router.get('/warehouse/exit', { tab: 'sales' })
}

const menu = computed<MenuAction[]>(() => [{ key: 'wf', label: t('ex.writeOff'), icon: IconTrashX }])

onMounted(() => {
  // B-EXIT-16: a link names the sale (`?sale=`): its window opens on arrival
  const id = Number(new URL(page.url, 'http://x').searchParams.get('sale'))
  if (id && props.sale && props.sale.id === id) {
    svSale.value = props.sale
    svOpen.value = true
  }
})
</script>

<template>
  <WarehouseFrame tab="exit" :low-count="lowStockCount" :title="t('ex.title')">
    <template #actions>
      <template v-if="can('warehouse.exit')">
        <TButton v-if="!phone" :icon="IconTrashX" @click="writeOff(null)">{{ t('ex.writeOff') }}</TButton>
        <TMenu v-else :actions="menu" :label="t('ex.more')" @select="writeOff(null)" />
        <TButton variant="main" :icon="IconReceipt" :class="{ 'flex-fill': phone }" @click="newSale">{{ t('ex.newSale') }}</TButton>
      </template>
    </template>

    <TSelect v-if="phone" v-model="tabModel" :options="tabOptions" :aria-label="t('ex.tabsLabel')" class="mb-3 fw-medium" />
    <!-- the tab's content is the tabs' panel (B-TABS-6); a phone picks the tab in the select above and draws the content alone -->
    <component :is="phone ? 'div' : TTabs" v-bind="phone ? {} : { modelValue: tabModel, tabs, label: t('ex.tabsLabel') }" @update:model-value="(v: string) => (tabModel = v)">

    <!-- Հարցումներ -->
    <template v-if="tab === 'requests'">
      <div v-if="!reqRows.length" class="card">
        <TEmptyState :icon="IconCircleCheck" :title="t('ex.reqEmpty')" :text="t('ex.reqEmptyText')" />
      </div>
      <template v-else>
        <div class="text-secondary small mb-2">{{ t('ex.reqLead') }}</div>
        <TDataTable :columns="reqCols" :rows="reqRows" row-key="key" :label="t('ex.tabs.requests')" :searchable="false" server-paged :stacked="phone" :loading="visit.loading.value" :error="visit.error.value" @retry="visit.retry">
          <template #cell-wo="{ row }">
            <span class="font-monospace fw-bold">{{ row.work_order.number }}</span>
            <div class="tb-num text-secondary small text-nowrap">{{ row.at }}</div>
            <TPlate v-if="!desktop" :plate="row.car.plate" class="mt-1" />
          </template>
          <template #cell-car="{ row }"><div class="lh-sm">{{ row.model }}</div><TPlate :plate="row.car.plate" /></template>
          <template #cell-part="{ row }"><div class="fw-medium lh-sm">{{ name(row.part) }}</div><div class="font-monospace small">{{ row.part.oem_code ?? t('ex.noCode') }}</div></template>
          <template #cell-asked="{ row }"><span class="fw-bold text-nowrap">{{ qty(row.quantity, row.part.unit) }}</span></template>
          <template #cell-free="{ row }"><span class="text-nowrap" :class="row.freeCls">{{ qty(row.free, row.part.unit) }}</span></template>
          <template #cell-act="{ row }"><TButton @click="answer(row)">{{ t('ex.answer') }}</TButton></template>
          <template #item="{ row }">
            <div class="d-flex gap-2 align-items-baseline">
              <span class="font-monospace fw-bold">{{ row.work_order.number }}</span>
              <span class="tb-num text-secondary small flex-fill">{{ row.at }}</span>
              <TPlate :plate="row.car.plate" />
            </div>
            <div class="fw-medium lh-sm mt-1">{{ name(row.part) }}</div>
            <div class="font-monospace small">{{ row.part.oem_code ?? t('ex.noCode') }}</div>
            <div class="d-flex gap-2 align-items-center mt-2">
              <span class="tb-num text-wrap small flex-fill"><span class="fw-bold">{{ t('ex.colAsked') }} {{ qty(row.quantity, row.part.unit) }}</span><span class="text-secondary"> · </span><span :class="row.freeCls">{{ t('ex.colFree') }} {{ qty(row.free, row.part.unit) }}</span></span>
              <TButton @click="answer(row)">{{ t('ex.answer') }}</TButton>
            </div>
          </template>
          <template v-if="requests && requests.last_page > 1" #footer>
            <TPagination v-model:page="reqPage" :pages="requests.last_page" :total="requests.total" :from="requests.from ?? 0" :to="requests.to ?? 0" />
          </template>
        </TDataTable>
      </template>
    </template>

    <!-- Վաճառք -->
    <template v-else-if="tab === 'sales'">
      <div v-if="!feedRows.length" class="card">
        <TEmptyState :icon="IconReceipt" :title="t('ex.salesEmpty')" :text="t('ex.salesEmptyText')">
          <TButton v-if="can('warehouse.exit')" variant="main" :icon="IconReceipt" @click="newSale">{{ t('ex.newSale') }}</TButton>
        </TEmptyState>
      </div>
      <TDataTable
        v-else
        :columns="feedCols"
        :rows="feedRows"
        row-key="key"
        :label="t('ex.tabs.sales')"
        :searchable="false"
        server-paged
        clickable
        :stacked="phone"
        :loading="visit.loading.value"
        :error="visit.error.value"
        @row-click="(r: FeedRowK) => openSale(saleIdOf(r))"
        @retry="visit.retry"
      >
        <template #cell-no="{ row }">
          <span class="font-monospace fw-bold">{{ row.number }}</span>
          <div class="tb-num text-secondary small text-nowrap">{{ row.at }}</div>
        </template>
        <template #cell-client="{ row }">{{ row.client.name }}</template>
        <template #cell-source="{ row }"><span :class="{ 'text-secondary': row.kind === 'return' || !row.work_order }">{{ sourceOf(row) }}</span></template>
        <template #cell-amount="{ row }"><span class="fw-medium text-nowrap" :class="{ 'text-orange': row.kind === 'return' }">{{ row.kind === 'return' ? '−' : '' }}{{ dram(row.total) }}</span></template>
        <template #cell-state="{ row }">
          <TBadge :tone="row.kind === 'return' || row.has_return ? 'orange' : 'green'">{{ row.kind === 'return' ? t('ex.returnKind') : row.has_return ? t('ex.hasReturn') : t('ex.sale') }}</TBadge>
        </template>
        <template #item="{ row }">
          <div class="d-flex gap-2 align-items-center">
            <span class="font-monospace fw-bold">{{ row.number }}</span>
            <TBadge :tone="row.kind === 'return' || row.has_return ? 'orange' : 'green'">{{ row.kind === 'return' ? t('ex.returnKind') : row.has_return ? t('ex.hasReturn') : t('ex.sale') }}</TBadge>
            <span class="ms-auto tb-num fw-medium text-nowrap" :class="{ 'text-orange': row.kind === 'return' }">{{ row.kind === 'return' ? '−' : '' }}{{ dram(row.total) }}</span>
          </div>
          <div class="small">{{ row.client.name }}</div>
          <div class="tb-num text-wrap text-secondary small">{{ row.at }} · {{ sourceOf(row) }}</div>
        </template>
        <template v-if="feed && feed.last_page > 1" #footer>
          <TPagination v-model:page="feedPage" :pages="feed.last_page" :total="feed.total" :from="feed.from ?? 0" :to="feed.to ?? 0" />
        </template>
      </TDataTable>
    </template>

    <!-- Դուրսգրում -->
    <template v-else>
      <div class="card mb-3">
        <div class="card-header gap-2">
          <h3 class="card-title">{{ t('ex.damagedTitle') }}</h3>
          <TBadge tone="red" class="tb-num">{{ damagedCount ?? 0 }}</TBadge>
        </div>
        <div v-if="!damaged?.length" class="card-body text-secondary small">{{ t('ex.damagedNone') }}</div>
        <div v-else class="list-group list-group-flush">
          <div v-for="d in damaged" :key="d.id" class="list-group-item d-flex flex-wrap gap-2 align-items-center">
            <div class="flex-fill min-w-0 tb-ex-place">
              <div class="fw-medium">{{ name(d.part) }}</div>
              <div class="small"><span class="font-monospace">{{ d.part.oem_code ?? t('ex.noCode') }}</span><span class="text-secondary"> · {{ d.invoice ?? '—' }}</span></div>
            </div>
            <div class="tb-num fw-bold text-nowrap">{{ t('ex.damagedLeft', { q: qty(d.left, d.part.unit) }) }}</div>
            <TButton v-if="can('warehouse.exit')" :icon="IconTrashX" @click="writeOff(d)">{{ t('ex.writeOff') }}</TButton>
          </div>
          <div v-if="(damagedCount ?? 0) > damaged.length" class="list-group-item text-secondary small">{{ t('ex.damagedMore', { shown: damaged.length, n: damagedCount }) }}</div>
        </div>
      </div>
      <div v-if="!wfRows.length" class="card">
        <TEmptyState :icon="IconInbox" :title="t('ex.wfEmpty')" :text="t('ex.wfEmptyText')" />
      </div>
      <TDataTable v-else :columns="wfCols" :rows="wfRows" row-key="key" :label="t('ex.tabs.write-offs')" :searchable="false" server-paged :stacked="phone" :flash="lit" :loading="visit.loading.value" :error="visit.error.value" @retry="visit.retry">
        <template #cell-no="{ row }"><span class="font-monospace fw-bold">{{ row.no }}</span><div class="tb-num text-secondary small text-nowrap">{{ row.at }}</div></template>
        <template #cell-part="{ row }"><div class="fw-medium lh-sm">{{ name(row.part) }}</div><div class="font-monospace small">{{ row.part.oem_code ?? t('ex.noCode') }}</div></template>
        <template #cell-place="{ row }"><span class="font-monospace small">{{ row.place ?? '—' }}</span></template>
        <template #cell-qty="{ row }"><span class="fw-bold text-nowrap">{{ qty(row.quantity, row.part.unit) }}</span></template>
        <template #cell-reason="{ row }">
          <TBadge :tone="REASON_TONE[row.reason]">{{ t(`ex.reasons.${row.reason}`) }}</TBadge>
          <div v-if="row.note" class="text-secondary small mt-1 text-break">{{ row.note }}</div>
        </template>
        <template #item="{ row }">
          <div class="d-flex gap-2 align-items-center">
            <span class="font-monospace fw-bold">{{ row.no }}</span>
            <TBadge :tone="REASON_TONE[row.reason]">{{ t(`ex.reasons.${row.reason}`) }}</TBadge>
            <span class="ms-auto tb-num fw-bold text-nowrap">{{ qty(row.quantity, row.part.unit) }}</span>
          </div>
          <div class="fw-medium mt-1">{{ name(row.part) }}</div>
          <div class="text-secondary small"><span class="font-monospace">{{ row.place ?? '—' }}</span> · {{ row.at }}</div>
          <div v-if="row.note" class="text-secondary small text-break">{{ row.note }}</div>
        </template>
        <template v-if="writeOffs && writeOffs.last_page > 1" #footer>
          <TPagination v-model:page="wfPage" :pages="writeOffs.last_page" :total="writeOffs.total" :from="writeOffs.from ?? 0" :to="writeOffs.to ?? 0" />
        </template>
      </TDataTable>
    </template>
    </component>
  </WarehouseFrame>

  <AnswerModal v-model:open="accOpen" :request="answering" />
  <SaleModal v-model:open="saleOpen" :preset="salePreset" :resume="saleResume" @new-client="newClient" @sold="sold" />
  <ClientPanel v-if="can('clients.manage')" :open="panelOpen" :makes="[]" :name="panelName" @update:open="panelClosed" @saved="clientMade" />
  <SaleViewModal v-model:open="svOpen" :sale="svSale" :loading="svLoading" @returned="returned" />
  <WriteOffModal v-model:open="wfOpen" :damaged="damagedFor" :reasons="reasons" @done="wrote" />
</template>
