<script setup lang="ts">
/**
 * Պահեստ · Պահեստամասեր (C1, C2, C3, C5, C6, C7 — the approved design, AS-003).
 * Desktop: the sections card beside the list (a table: picture, name + kind, the OEM code with «+N կոդ» and the matched
 * code, brand, the first two models and «+N», quantity with its state, price). Tablet: three columns, the section and the
 * kind as filters. Phone: a list, the bar's filters in the sheet (B-FILTER-17). The search, the section, the kind, the
 * model, «Ակտիվ / Արխիվ» and the page live in the URL (`useListQuery`, B-PAGE-4); the server searches every code without
 * spaces or dashes (C2). States: empty library (no bar — G-UX-14, B-STATE-2), nothing found (with «Մաքրել որոնումը»),
 * a refresh keeps the rows (B-TABLE-9), a failed one says so with «Կրկին փորձել» (B-STATE-6, -7).
 * The main button «Մուտքագրել» opens the entry (E1, B-STOCK-2, -19…22); a row's «⋯» the sale price's window (E2, B-PRICE-1)
 * and the main code's window (K1, B-CODE-1). A part without its main code reads «Կոդ չկա» and the bar's filter «Կոդ չկա»
 * lists them with its count (D-AS-10, Q1 (a); B-CODE-9); a part found by an old code says «հին կոդ … → …» (B-CODE-10).
 * O12 (AS-009, B-STOCK-24): «Չդասավորված» — a pressed-state toggle with its count beside the filters (`?place=none`, in the
 * URL) lists the parts an invoice left with no place; such a row reads «Առանց տեղի · N» and «Տեղադրել» opens the move
 * window from no place, the whole quantity offered (B-STOCK-8).
 * Rules carried: B-PARTS-1…11, B-ROWACT-1…3, B-FILTER-1…34 (by TFilterBar), B-SEARCH-*, B-TABLE-*, B-ROW-1…9, B-PAG-*, B-HEADER-1…3,
 * B-TABS-3, -6, B-STATE-2…11, B-PRESS-*, B-DRAWER-* (the part form), B-MODAL-* (makes, import), B-IMPORT-*.
 */
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { IconArchiveOff, IconBarcode, IconCar, IconCurrencyDram, IconFileImport, IconPackage, IconPackageImport, IconPlus, IconSearchOff } from '@tabler/icons-vue'
import {
  TBadge,
  TButton,
  TDataTable,
  TEmptyState,
  TErrorState,
  TFilterBar,
  TMenu,
  TPagination,
  TSegmented,
  useListQuery,
  useMedia,
  useToasts,
  PHONE,
  TABLET,
  type Column,
  type FilterDef,
  type ListFilterValues,
  type MenuAction,
  type SegmentedOption,
} from '@/ui'
import WarehouseFrame from '@/warehouse/WarehouseFrame.vue'
import SectionNav from '@/warehouse/SectionNav.vue'
import PartForm from '@/warehouse/PartForm.vue'
import MakesModal from '@/warehouse/MakesModal.vue'
import ImportModal from '@/warehouse/ImportModal.vue'
import EntryModal from '@/warehouse/EntryModal.vue'
import PriceModal from '@/warehouse/PriceModal.vue'
import CodeModal, { type CodePart } from '@/warehouse/CodeModal.vue'
import MoveModal from '@/warehouse/MoveModal.vue'
import { sectionIcon } from '@/warehouse/icons'
import { STATE_TONE, fmtQty, matchedOther, pick, splitHit, stockState } from '@/warehouse/logic'
import { rememberList, useVisitState } from '@/warehouse/useVisitState'
import { useWh } from '@/warehouse/useWh'
import { listUrl } from '@/ui/logic/query'
import { isModifiedClick } from '@/ui/navigate'
import type { CodeHistory, Make, Paginated, PartRow, PriceHistory, Section, TreeRow } from '@/warehouse/types'

const props = defineProps<{
  filters: { q: string; section: number | null; kind: number | null; model: number | null; archived: boolean; nocode: boolean; unplaced?: boolean }
  parts: Paginated<PartRow>
  sections: Section[]
  makes: Make[]
  units: string[]
  codeTypes: string[]
  lowStockCount: number
  tree?: TreeRow[]
  priceHistory?: PriceHistory | null
  codeHistory?: CodeHistory | null
  /** The parts the filter «Կոդ չկա» would list under the other filters (D-AS-10, Q1 (a)). */
  noCodeCount: number
  /** O12: the parts «Չդասավորված» would list under the other filters. */
  unplacedCount?: number
}>()
const { t, en, name, unit, money, can } = useWh()
const toasts = useToasts()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)
rememberList()

/* ── the list's state in the URL ── */
const defs = computed<FilterDef[]>(() => [
  { key: 'section', label: t('wh.parts.section'), options: props.sections.map((s) => ({ value: String(s.id), label: pick(s, en.value) })) },
  { key: 'kind', label: t('wh.parts.kind'), options: props.sections.flatMap((s) => s.kinds.map((k) => ({ value: String(k.id), label: pick(k, en.value) }))) },
  { key: 'model', label: t('wh.parts.model'), options: props.makes.flatMap((m) => m.models.map((v) => ({ value: String(v.id), label: `${m.name} ${v.name}` }))) },
  { key: 'archived', label: t('wh.parts.archive'), options: [{ value: '0', label: t('wh.parts.active') }, { value: '1', label: t('wh.parts.archived') }], default: ['0'] },
  // B-CODE-9: the parts without their main code, with the count
  { key: 'code', label: t('wh.parts.codeFilter'), options: [{ value: 'none', label: t('wh.code.none'), count: props.noCodeCount }] },
  // O12: «Չդասավորված» is its own toggle beside the bar (the approved design), not one of the bar's filters
  { key: 'place', label: t('wh.unsorted.filter'), options: [{ value: 'none', label: t('wh.unsorted.filter'), count: props.unplacedCount ?? 0 }] },
])
// the «Կոդ չկա» count follows the other filters, so it comes back with the list (B-CODE-9)
const list = useListQuery(() => defs.value, { only: ['parts', 'filters', 'flash', 'noCodeCount', 'unplacedCount'] })
const visit = useVisitState('/warehouse')
const sectionNow = computed(() => Number(list.values.value.section?.[0]) || null)
const kindNow = computed(() => Number(list.values.value.kind?.[0]) || null)

/** The bar's filters: on a desktop the sections card chooses the section and the kind (B-FILTER-14: the kind depends on it). */
const barDefs = computed<FilterDef[]>(() => {
  const [section, kind, model, , code] = defs.value
  const kinds = { ...kind!, options: (props.sections.find((s) => s.id === sectionNow.value)?.kinds ?? []).map((k) => ({ value: String(k.id), label: pick(k, en.value) })) }
  if (desktop.value) return [model!, code!]
  return sectionNow.value ? [section!, kinds, model!, code!] : [section!, model!, code!]
})
function setBarValues(v: ListFilterValues) {
  const next = { ...list.values.value, ...v }
  if ((v.section?.[0] ?? null) !== (list.values.value.section?.[0] ?? null)) next.kind = []
  list.values.value = next
}
function pickSection(section: number | null, kind: number | null) {
  list.values.value = { ...list.values.value, section: section ? [String(section)] : [], kind: kind ? [String(kind)] : [] }
}
const hrefOf = (section: number | null, kind: number | null) =>
  listUrl('/warehouse', defs.value, { ...list.state.value, page: 1, values: { ...list.values.value, section: section ? [String(section)] : [], kind: kind ? [String(kind)] : [] } })
const archOptions = computed<SegmentedOption[]>(() => [
  { value: '0', label: t('wh.parts.active') },
  { value: '1', label: t('wh.parts.archived') },
])
const arch = computed({
  get: () => list.values.value.archived?.[0] ?? '0',
  set: (v: string) => (list.values.value = { ...list.values.value, archived: [v] }),
})

/* ── the rows ── */
const q = computed(() => props.filters.q)
const filtered = computed(() => !!q.value || !!props.filters.section || !!props.filters.kind || !!props.filters.model || props.filters.archived || props.filters.nocode || !!props.filters.unplaced)
/** O12's toggle (B-STOCK-24): on / off in the URL like any filter (B-PAGE-4); shown while there is something to sort or it is on. */
const unsortedOn = computed(() => list.values.value.place?.[0] === 'none')
const toggleUnsorted = () => (list.values.value = { ...list.values.value, place: unsortedOn.value ? [] : ['none'] })
const libraryEmpty = computed(() => props.parts.total === 0 && !filtered.value)
const kindName = (p: PartRow) => {
  const s = props.sections.find((x) => x.id === p.section_id)
  const k = s?.kinds.find((x) => x.id === p.kind_id)
  return `${pick(s ?? { name_hy: p.section }, en.value)} › ${pick(k ?? { name_hy: p.kind }, en.value)}`
}
const rowsView = computed(() =>
  props.parts.data.map((p) => {
    const state = stockState(p.total, p.low, p.is_archived)
    // D-AS-10: the main code, or «Կոդ չկա» — another code is never shown in its place
    const oem = p.oem_code ?? ''
    const others = p.all_codes.filter((c) => c !== oem)
    return {
      ...p,
      key: p.id,
      label: name(p),
      kindText: kindName(p),
      oem,
      hit: splitHit(oem, q.value),
      more: others.length,
      alt: matchedOther(p.all_codes, oem, q.value),
      noCode: !p.oem_code,
      oldHit: p.old_code && p.oem_code ? t('wh.code.oldHit', { old: p.old_code, code: p.oem_code }) : '',
      chips: p.models.slice(0, 2).map((m) => m.name),
      chipMore: p.models.length > 2 ? p.models.length - 2 : 0,
      qtyText: fmtQty(p.total),
      unitText: unit(p.unit),
      state,
      tone: STATE_TONE[state],
      price: money(p.sale_price),
      icon: sectionIcon(props.sections.find((s) => s.id === p.section_id)?.name_en),
      // O12: under «Չդասավորված» the row says what lies with no place and offers «Տեղադրել»
      uns: unsortedOn.value && p.unplaced ? t('wh.unsorted.badge', { qty: fmtQty(p.unplaced.quantity) }) : null,
    }
  }),
)
type RowView = (typeof rowsView.value)[number]
const columns = computed<Column<RowView>[]>(() =>
  desktop.value
    ? [
        { key: 'pic', label: t('wh.parts.col.pic'), width: '6%' },
        { key: 'label', label: t('wh.parts.col.name'), width: '31%' },
        { key: 'oem', label: t('wh.parts.col.code'), width: '19%' },
        { key: 'brand', label: t('wh.parts.col.brand'), width: '9%' },
        { key: 'models', label: t('wh.parts.col.models'), width: '14%' },
        { key: 'qty', label: `${t('wh.parts.col.qty')} · ${t('wh.parts.col.unit')}`, align: 'end', width: '12%' },
        { key: 'price', label: unsortedOn.value ? t('wh.unsorted.actions') : t('wh.parts.col.price'), align: 'end', numeric: true, width: '9%' },
      ]
    : [
        { key: 'label', label: `${t('wh.parts.col.name')} · ${t('wh.parts.col.code')}`, width: '54%' },
        { key: 'models', label: t('wh.parts.col.models'), width: '26%' },
        { key: 'qty', label: t('wh.parts.col.qty'), align: 'end', width: '20%' },
      ],
)
const open = (r: RowView) => router.visit(`/warehouse/parts/${r.id}`)
/** B-PRESS-10: Ctrl / middle click on the name opens a new tab (the row stays); a plain click is the row's press. */
function keepModified(e: MouseEvent) {
  if (isModifiedClick(e)) e.stopPropagation()
  else e.preventDefault()
}
const pageNo = computed({ get: () => props.parts.current_page, set: (n: number) => (list.page.value = n) })
function clearSearch() {
  list.commit({ search: '' })
}
function clearAll() {
  list.commit({ search: '', values: {} })
}
const unarchiving = ref<number | null>(null)
function unarchive(r: RowView) {
  if (unarchiving.value !== null) return
  unarchiving.value = r.id
  router.put(`/warehouse/parts/${r.id}/archived`, { is_archived: false }, {
    preserveScroll: true,
    onSuccess: () => toasts.show('success', t('wh.parts.unarchived', { name: r.label })),
    onFinish: () => (unarchiving.value = null),
  })
}

/* ── the windows ── */
const formOpen = ref(false)
const makesOpen = ref(false)
const importOpen = ref(false)
const moreActions = computed<MenuAction[]>(() => [
  ...(can('warehouse.parts.manage') && can('warehouse.stock.receive') ? [{ key: 'new', label: t('wh.parts.new'), icon: IconPlus }] : []),
  ...(can('warehouse.parts.manage') ? [{ key: 'makes', label: t('wh.parts.makes'), icon: IconCar }] : []),
  ...(can('warehouse.parts.import') ? [{ key: 'import', label: t('wh.parts.import'), icon: IconFileImport }] : []),
])
function onMore(key: string) {
  if (key === 'makes') makesOpen.value = true
  if (key === 'import') importOpen.value = true
  if (key === 'new') formOpen.value = true
}

/* ── the entry (E1) and the sale price's window (E2) ── */
const entryOpen = ref(false)
/** The rows the person just changed light up (B-STOCK-15, -22, B-PRICE-5). */
const lit = ref<number[]>([])
function entered(_stock: number | null, _place: string, partId: number | null) {
  if (partId) lit.value = [partId]
}
const priceOpen = ref(false)
const pricePart = ref<{ id: number; name: string; sale_price: number } | null>(null)
const codeOpen = ref(false)
const codePart = ref<CodePart | null>(null)
/** B-ROWACT-1…3: the row's «⋯» — the price for the prices' key (B-PRICE-1), the code for the library's (B-CODE-1). */
const rowActions = computed<MenuAction[] | undefined>(() => {
  const a: MenuAction[] = [
    ...(can('warehouse.prices.manage') ? [{ key: 'price', label: t('wh.price.menu'), icon: IconCurrencyDram }] : []),
    ...(can('warehouse.parts.manage') ? [{ key: 'code', label: t('wh.code.menu'), icon: IconBarcode }] : []),
  ]
  return a.length ? a : undefined
})
function onRowAction(key: string, r: RowView) {
  if (key === 'price') {
    pricePart.value = { id: r.id, name: r.label, sale_price: r.sale_price }
    priceOpen.value = true
  } else if (key === 'code') {
    codePart.value = { id: r.id, name: r.label, oem_code: r.oem_code, brand: r.brand }
    codeOpen.value = true
  }
}
/* ── O12: «Տեղադրել» — the move window from no place (B-STOCK-24) ── */
const putOpen = ref(false)
const putRow = ref<RowView | null>(null)
const putPlace = computed(() => (putRow.value?.unplaced ? { id: putRow.value.unplaced.stock_id, quantity: putRow.value.unplaced.quantity, cell: null, description: null } : null))
function putUnplaced(r: RowView) {
  putRow.value = r
  putOpen.value = true
}
function loadTree() {
  router.reload({ only: ['tree'] })
}
</script>

<template>
  <WarehouseFrame tab="parts" :low-count="lowStockCount">
    <template #actions>
      <template v-if="!phone">
        <TButton v-if="can('warehouse.parts.manage')" :icon="IconCar" @click="makesOpen = true">{{ t('wh.parts.makes') }}</TButton>
        <TButton v-if="can('warehouse.parts.import')" :icon="IconFileImport" @click="importOpen = true">{{ t('wh.parts.import') }}</TButton>
      </template>
      <TMenu v-else-if="moreActions.length" :actions="moreActions" :label="t('wh.more')" @select="onMore" />
      <!-- E1 (D-AS-3): the main button enters a part; the library's «Նոր պահեստամաս» stays as a secondary one (B-BASE-6) -->
      <TButton v-if="can('warehouse.parts.manage') && (!phone || !can('warehouse.stock.receive'))" :variant="can('warehouse.stock.receive') ? 'secondary' : 'main'" :icon="IconPlus" @click="formOpen = true">{{ t('wh.parts.new') }}</TButton>
      <TButton v-if="can('warehouse.stock.receive')" variant="main" :icon="IconPackageImport" @click="entryOpen = true">{{ t('wh.entry.open') }}</TButton>
    </template>

    <div class="d-flex gap-3 align-items-start">
      <div v-if="desktop" style="flex: 0 0 248px">
        <SectionNav :sections="sections" :section="sectionNow" :kind="kindNow" :can-edit="can('warehouse.parts.manage')" :href-of="hrefOf" @pick="pickSection" />
      </div>
      <div class="flex-fill min-w-0">
        <div v-if="libraryEmpty" class="card">
          <TEmptyState :icon="IconPackage" :title="t('wh.parts.emptyTitle')" :text="t('wh.parts.emptyText')">
            <div class="d-flex gap-2 flex-wrap justify-content-center">
              <TButton v-if="can('warehouse.parts.import')" :icon="IconFileImport" @click="importOpen = true">{{ t('wh.parts.import') }}</TButton>
              <TButton v-if="can('warehouse.parts.manage')" :variant="can('warehouse.stock.receive') ? 'secondary' : 'main'" :icon="IconPlus" @click="formOpen = true">{{ t('wh.parts.new') }}</TButton>
              <TButton v-if="can('warehouse.stock.receive')" variant="main" :icon="IconPackageImport" @click="entryOpen = true">{{ t('wh.entry.open') }}</TButton>
            </div>
          </TEmptyState>
        </div>
        <template v-else>
          <div class="card mb-0">
            <div class="card-body py-3 d-flex flex-column gap-2">
              <div class="d-flex flex-wrap gap-2 align-items-start">
                <div class="flex-fill min-w-0">
                  <TFilterBar
                    v-model:search="list.search.value"
                    :values="list.values.value"
                    :filters="barDefs"
                    :label="t('wh.parts.listLabel')"
                    :search-placeholder="t('wh.parts.search')"
                    @update:values="setBarValues"
                  />
                </div>
                <TButton
                  v-if="(unplacedCount ?? 0) > 0 || unsortedOn"
                  :icon="IconPackageImport"
                  :class="{ 'border-primary text-primary': unsortedOn }"
                  :aria-pressed="unsortedOn"
                  @click="toggleUnsorted"
                >
                  {{ t('wh.unsorted.filter') }}<span class="badge bg-orange text-orange-fg tb-count-badge tb-num">{{ unplacedCount ?? 0 }}</span>
                </TButton>
                <TSegmented v-model="arch" :options="archOptions" :label="t('wh.parts.archive')" />
              </div>
              <div v-if="q && parts.data.length" class="text-secondary small">{{ t('wh.parts.searchedNote') }}</div>
            </div>
          </div>

          <div v-if="visit.error.value && !parts.data.length" class="card mt-3">
            <TErrorState :title="t('wh.parts.errTitle')" :text="t('wh.parts.errText')" @retry="visit.retry" />
          </div>
          <div v-else-if="!parts.data.length" class="card mt-3">
            <TEmptyState :icon="IconSearchOff" :title="q ? t('wh.parts.noneTitle', { q }) : t('wh.parts.noneFilterTitle')" :text="t('wh.parts.noneText')">
              <TButton v-if="q" @click="clearSearch">{{ t('wh.parts.clearSearch') }}</TButton>
              <TButton v-else @click="clearAll">{{ t('ui.clearFilters') }}</TButton>
            </TEmptyState>
          </div>
          <div v-else class="mt-3">
            <TDataTable
              :columns="columns"
              :rows="rowsView"
              row-key="key"
              :label="t('wh.parts.listLabel')"
              :searchable="false"
              clickable
              server-paged
              :stacked="phone"
              :loading="visit.loading.value"
              :error="visit.error.value"
              :row-class="(r) => (r.is_archived ? 'tb-row-archived' : undefined)"
              :actions="rowActions"
              :flash="lit"
              @row-click="open"
              @action="onRowAction"
              @retry="visit.retry"
            >
              <template #cell-pic="{ row }">
                <span class="avatar avatar-sm tb-wh-avatar"><component :is="row.icon" :size="18" aria-hidden="true" /></span>
              </template>
              <template #cell-label="{ row }">
                <div v-if="desktop">
                  <a :href="`/warehouse/parts/${row.id}`" class="text-reset fw-medium d-block lh-sm" @click="keepModified">{{ row.label }}</a>
                  <div class="text-secondary small">{{ row.kindText }}</div>
                </div>
                <div v-else class="d-flex gap-3 align-items-center">
                  <span class="avatar tb-wh-avatar"><component :is="row.icon" :size="20" aria-hidden="true" /></span>
                  <div class="min-w-0">
                    <a :href="`/warehouse/parts/${row.id}`" class="text-reset fw-medium d-block lh-sm" @click="keepModified">{{ row.label }}</a>
                    <div class="small">
                      <TBadge v-if="row.noCode" tone="orange">{{ t('wh.code.none') }}</TBadge>
                      <span v-else class="font-monospace">{{ row.hit[0] }}<mark v-if="row.hit[1]" class="px-0">{{ row.hit[1] }}</mark>{{ row.hit[2] }}</span>
                      <span v-if="row.more" class="text-secondary"> · {{ t('wh.parts.codesMore', { n: row.more }) }}</span>
                      <span class="text-secondary"> · {{ row.brand || '—' }} · {{ row.price }}</span>
                    </div>
                    <div v-if="row.oldHit" class="text-secondary small font-monospace">{{ row.oldHit }}</div>
                  </div>
                </div>
              </template>
              <template #cell-oem="{ row }">
                <TBadge v-if="row.noCode" tone="orange">{{ t('wh.code.none') }}</TBadge>
                <span v-else class="font-monospace small text-nowrap">{{ row.hit[0] }}<mark v-if="row.hit[1]" class="px-0">{{ row.hit[1] }}</mark>{{ row.hit[2] }}</span>
                <span v-if="row.more" class="badge bg-secondary-lt ms-1">{{ t('wh.parts.codesMore', { n: row.more }) }}</span>
                <div v-if="row.alt" class="text-secondary small">{{ t('wh.parts.matched', { code: row.alt }) }}</div>
                <div v-if="row.oldHit" class="text-secondary small font-monospace">{{ row.oldHit }}</div>
              </template>
              <template #cell-brand="{ row }">{{ row.brand || '—' }}</template>
              <template #cell-models="{ row }">
                <div class="d-flex flex-wrap gap-1">
                  <span v-for="c in row.chips" :key="c" class="badge bg-blue-lt">{{ c }}</span>
                  <span v-if="row.chipMore" class="badge bg-secondary-lt">+{{ row.chipMore }}</span>
                </div>
              </template>
              <template #cell-qty="{ row }">
                <div class="tb-num fw-bold text-nowrap">{{ row.qtyText }} <span class="fw-normal text-secondary">{{ row.unitText }}</span></div>
                <TBadge v-if="row.uns" tone="orange">{{ row.uns }}</TBadge>
                <TBadge v-else :tone="row.tone">{{ t(`wh.state.${row.state}`) }}</TBadge>
                <div v-if="row.uns && !desktop && can('warehouse.stock.move')" class="mt-2"><TButton @click.stop="putUnplaced(row)">{{ t('wh.unsorted.put') }}</TButton></div>
              </template>
              <template #cell-price="{ row }">
                <TButton v-if="row.uns && can('warehouse.stock.move')" size="sm" @click.stop="putUnplaced(row)">{{ t('wh.unsorted.put') }}</TButton>
                <span v-else class="text-nowrap">{{ row.price }}</span>
              </template>
              <template #item="{ row }">
                <div class="d-flex gap-3 align-items-start">
                  <span class="avatar tb-wh-avatar"><component :is="row.icon" :size="20" aria-hidden="true" /></span>
                  <div class="flex-fill min-w-0">
                    <div class="fw-medium lh-sm">{{ row.label }}</div>
                    <div class="small mt-1">
                      <TBadge v-if="row.noCode" tone="orange">{{ t('wh.code.none') }}</TBadge>
                      <span v-else class="font-monospace">{{ row.hit[0] }}<mark v-if="row.hit[1]" class="px-0">{{ row.hit[1] }}</mark>{{ row.hit[2] }}</span>
                      <span v-if="row.more" class="text-secondary"> · {{ t('wh.parts.codesMore', { n: row.more }) }}</span>
                    </div>
                    <div v-if="row.alt" class="text-secondary small">{{ t('wh.parts.matched', { code: row.alt }) }}</div>
                    <div v-if="row.oldHit" class="text-secondary small font-monospace">{{ row.oldHit }}</div>
                    <div class="d-flex flex-wrap gap-1 mt-2">
                      <span v-for="c in row.chips" :key="c" class="badge bg-blue-lt">{{ c }}</span>
                      <span v-if="row.chipMore" class="badge bg-secondary-lt">+{{ row.chipMore }}</span>
                    </div>
                  </div>
                  <div class="text-end flex-shrink-0">
                    <div class="tb-num fw-bold text-nowrap">{{ row.qtyText }} <span class="fw-normal text-secondary">{{ row.unitText }}</span></div>
                    <TBadge :tone="row.tone">{{ t(`wh.state.${row.state}`) }}</TBadge>
                    <div class="tb-num text-secondary small mt-1">{{ row.price }}</div>
                  </div>
                </div>
                <div v-if="row.uns" class="mt-2 d-flex gap-2 align-items-center" style="padding-inline-start: 52px">
                  <TBadge tone="orange">{{ row.uns }}</TBadge>
                  <TButton v-if="can('warehouse.stock.move')" class="ms-auto" @click.stop="putUnplaced(row)">{{ t('wh.unsorted.put') }}</TButton>
                </div>
                <div v-if="row.is_archived && can('warehouse.parts.manage')" class="mt-2" style="padding-inline-start: 52px">
                  <TButton size="sm" :icon="IconArchiveOff" :loading="unarchiving === row.id" @click.stop="unarchive(row)">{{ t('wh.parts.unarchive') }}</TButton>
                </div>
              </template>
              <template #footer>
                <TPagination
                  v-model:page="pageNo"
                  :pages="parts.last_page"
                  :total="parts.total"
                  :from="parts.from ?? 0"
                  :to="parts.to ?? 0"
                />
              </template>
            </TDataTable>
          </div>
          <div v-if="filters.archived" class="text-secondary small mt-2">{{ t('wh.parts.archNote') }}</div>
        </template>
      </div>
    </div>

    <PartForm v-model:open="formOpen" :sections="sections" :makes="makes" :units="units" :code-types="codeTypes" />
    <MakesModal v-model:open="makesOpen" :makes="makes" />
    <ImportModal v-model:open="importOpen" />
    <EntryModal v-model:open="entryOpen" :sections="sections" :tree="tree ?? null" @need-tree="loadTree" @saved="entered" />
    <PriceModal v-model:open="priceOpen" :part="pricePart" :history="priceHistory" @saved="(id) => (lit = [id])" />
    <CodeModal v-model:open="codeOpen" :part="codePart" :history="codeHistory" @saved="(id) => (lit = [id])" />
    <MoveModal v-model:open="putOpen" :place="putPlace" :part-name="putRow?.label ?? ''" :unit="putRow?.unit ?? 'հատ'" :tree="tree ?? null" @need-tree="loadTree" @saved="() => putRow && (lit = [putRow.id])" />
  </WarehouseFrame>
</template>
