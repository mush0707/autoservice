<script setup lang="ts">
/**
 * One part's page (D4, C4, C5, D1–D3 — the approved design: the part as a full page, AS-003). The header: the way back to
 * the list it came from (its filters and page kept — B-NEVER-7), the name with its state, «Խմբագրել», «⋯» (archive,
 * delete) and the main «Տեղադրել». «Որտեղ է դրված»: every place with its quantity, «Փոխել» and «Տեղափոխել» per place, the
 * total against the minimum; a cell opens on Տեղեր. Beside it the part's data: codes, brand, price, unit, the models it
 * fits. A saved stock change lights its row and marks a new place «Նոր» (B-STOCK-15, B-FEEDBACK-1). Delete is refused
 * while the part lies anywhere or an order / an invoice names it, with archiving offered instead (C5, B-PARTS-12); `?put=1` opens «Տեղադրել» (from Քիչ մնացորդ) — the entry
 * window with the part fixed (E1, B-STOCK-2); «Փոխել» / «Պատմություն» beside the price opens the price window (E2, B-PRICE-1);
 * «Փոխել» («Ավելացնել կոդ» when it has none) / «Պատմություն» beside the code opens the code's window (K1, B-CODE-1), as does
 * the form's «Փոխել» and `?code=1` (the entry's «Տալ կոդ» — B-STOCK-23).
 * Rules carried: B-HEADER-1…3, B-PAGE-1…3, B-STOCK-1…23, B-PRICE-1…8, B-CODE-1…10, B-PICKER-*, B-PARTFORM-*, B-CONFIRM-*, B-MODAL-*, B-FEEDBACK-1.
 */
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { IconArchive, IconArchiveOff, IconArrowLeft, IconBox, IconMapPin, IconMapPinOff, IconPackageImport, IconPencil, IconTrash } from '@tabler/icons-vue'
import { TBadge, TButton, TConfirmDialog, TDataTable, TEmptyState, TIconButton, TMenu, TModal, useFlash, useMedia, useToasts, PHONE, TABLET, type Column, type MenuAction } from '@/ui'
import PartForm from '@/warehouse/PartForm.vue'
import EntryModal, { type EntryPart } from '@/warehouse/EntryModal.vue'
import PriceModal from '@/warehouse/PriceModal.vue'
import CodeModal, { type CodePart } from '@/warehouse/CodeModal.vue'
import QtyModal from '@/warehouse/QtyModal.vue'
import MoveModal from '@/warehouse/MoveModal.vue'
import { sectionIcon } from '@/warehouse/icons'
import { STATE_TONE, pick, stockState, yearsText } from '@/warehouse/logic'
import { useWh } from '@/warehouse/useWh'
import { LIST_KEY } from '@/warehouse/useVisitState'
import { pressNavigate } from '@/ui/navigate'
import type { CodeHistory, Make, PartFull, PriceHistory, Section, StockPlace, TreeRow } from '@/warehouse/types'
import type { PartMovement } from '@/exit/types'
import { saleHref, writeOffNo } from '@/exit/logic'

const props = defineProps<{
  part: PartFull
  places: StockPlace[]
  /** B-PARTS-12: the server's reason when an order or an invoice names the part (null — it may be deleted). */
  deleteRefused?: string | null
  sections: Section[]
  makes: Make[]
  units: string[]
  codeTypes: string[]
  tree?: TreeRow[]
  priceHistory?: PriceHistory | null
  codeHistory?: CodeHistory | null
  /** W6 / B-028 (AS-023): its sales, returns and write-offs, newest first. */
  movements?: PartMovement[]
}>()
const { t, en, name, unit, qty, money, can } = useWh()
const toasts = useToasts()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)

/** Back to the list as it was (its URL is kept by the list page — B-NEVER-7). */
const listUrl = (() => {
  try {
    return sessionStorage.getItem(LIST_KEY) || '/warehouse'
  } catch {
    return '/warehouse'
  }
})()

const title = computed(() => name(props.part))
const state = computed(() => stockState(props.part.total, props.part.low))
const section = computed(() => props.sections.find((s) => s.id === props.part.section_id))
const kind = computed(() => section.value?.kinds.find((k) => k.id === props.part.kind_id))
const secKind = computed(() => `${pick(section.value ?? { name_hy: props.part.section }, en.value)} › ${pick(kind.value ?? { name_hy: props.part.kind }, en.value)}`)
const otherName = computed(() => (en.value ? props.part.name_hy : props.part.name_en))
const icon = computed(() => sectionIcon(section.value?.name_en))
const models = computed(() => {
  const all = props.makes.flatMap((m) => m.models.map((v) => ({ ...v, make: m.name })))
  return props.part.models.map((m) => {
    const v = all.find((x) => x.id === m.id)
    return v ? `${v.make} ${v.name} · ${yearsText(v.year_from, v.year_to)}` : m.name
  })
})
// O12 (B-STOCK-24): a row with neither a cell nor a description is what an invoice brought, not placed yet
const placeName = (p: StockPlace) => p.cell?.full_code ?? p.description?.text ?? t('wh.move.noPlace')
const rackOf = (code: string) => code.split('-').slice(0, 2).join('-')

/* ── W6 / B-028: the movements — a sale or a return opens its sale's window on «Ելք», a write-off the «Դուրսգրում» tab ── */
const MV_TONE = { sale: 'green', return: 'orange', write_off: 'red' } as const
const mvRows = computed(() =>
  (props.movements ?? []).map((m) => ({
    ...m,
    label: m.kind === 'return' && m.broken ? t('ex.mv.returnBroken') : t(`ex.mv.${m.kind}`),
    no: m.number ?? (m.id ? writeOffNo(m.id) : '—'),
    href: !can('warehouse.exit') ? null : m.sale_id ? saleHref(m.sale_id) : m.kind === 'write_off' ? '/warehouse/exit?tab=write-offs' : null,
    // B-EXIT-22: only what moved the stock has a sign — a broken return and a damaged item's write-off none
    sign: !m.from_stock ? '' : m.kind === 'return' ? '+' : '−',
    what: m.kind === 'write_off' && m.reason ? t(`ex.reasons.${m.reason}`) : (m.client ?? ''),
  })),
)
type MvRow = (typeof mvRows.value)[number]
const mvCols = computed<Column<MvRow>[]>(() => [
  { key: 'kind', label: t('ex.colState'), width: '20%' },
  { key: 'no', label: t('ex.colNo'), width: '16%' },
  { key: 'what', label: `${t('ex.colClient')} · ${t('ex.colReason')}`, width: '26%' },
  { key: 'qty', label: t('ex.colQty'), align: 'end', numeric: true, width: '12%' },
  { key: 'when', label: `${t('ex.colWho')} · ${t('ex.colWhen')}`, width: '26%' },
])

/* ── the stock windows ── */
const putOpen = ref(false)
const qtyOpen = ref(false)
const moveOpen = ref(false)
const current = ref<StockPlace | null>(null)
const putPart = computed<EntryPart>(() => ({ id: props.part.id, name: title.value, oem: props.part.oem_code, unit: props.part.unit, total: props.part.total, sale_price: props.part.sale_price }))
/* the sale price's window (E2, B-PRICE-1): «Փոխել» for the prices' key, «Պատմություն» to read */
const priceOpen = ref(false)
const pricePart = computed(() => ({ id: props.part.id, name: title.value, sale_price: props.part.sale_price }))
/* the main code's window (K1, B-CODE-1): «Փոխել» / «Ավելացնել կոդ» for the library's key, «Պատմություն» to read */
const codeOpen = ref(false)
const codePart = computed<CodePart>(() => ({ id: props.part.id, name: title.value, oem_code: props.part.oem_code, brand: props.part.brand }))
const lit = useFlash()
const fresh = ref<number | null>(null)
/** The places before a window opened: «Նոր» marks only a place that was not there (B-STOCK-15). */
let known = new Set<number>()
watch([putOpen, qtyOpen, moveOpen], (o) => {
  if (o.some(Boolean)) known = new Set(props.places.map((p) => p.id))
})
function saved(id: number | null, source: number | null = null) {
  if (!id) return
  fresh.value = known.has(id) ? null : id
  // a move lights both places (B-STOCK-15); a place emptied by it is gone
  void nextTick(() => lit.flash([id, ...(source && props.places.some((p) => p.id === source) ? [source] : [])]))
}
function loadTree() {
  router.reload({ only: ['tree'] })
}
function change(p: StockPlace) {
  current.value = p
  qtyOpen.value = true
}
function move(p: StockPlace) {
  current.value = p
  moveOpen.value = true
}
onMounted(() => {
  const query = new URLSearchParams(window.location.search)
  const put = query.get('put') === '1'
  const code = query.get('code') === '1'
  if (!put && !code) return
  if (put && can('warehouse.stock.receive')) putOpen.value = true
  // B-STOCK-23: the entry's «Տալ կոդ» comes here with the code's window open
  else if (code) codeOpen.value = true
  // the link's «open the window» is used once: a reload or Back never reopens it
  router.get(window.location.pathname, {}, { replace: true, preserveState: true, preserveScroll: true, only: ['flash'] })
})

/* ── edit, archive, delete ── */
const formOpen = ref(false)
const refusedOpen = ref(false)
const serverRefusal = ref('')
const confirmDelete = ref(false)
const deleting = ref(false)
const actions = computed<MenuAction[]>(() =>
  can('warehouse.parts.manage')
    ? [
        props.part.is_archived
          ? { key: 'unarchive', label: t('wh.part.unarchive'), icon: IconArchiveOff }
          : { key: 'archive', label: t('wh.part.archive'), icon: IconArchive },
        { key: 'delete', label: t('wh.delete'), icon: IconTrash, danger: true },
      ]
    : [],
)
const archiving = ref(false)
function setArchived(v: boolean) {
  if (archiving.value) return
  archiving.value = true
  router.put(`/warehouse/parts/${props.part.id}/archived`, { is_archived: v }, {
    preserveScroll: true,
    onFinish: () => (archiving.value = false),
    onSuccess: () => {
      refusedOpen.value = false
      toasts.show('success', t(v ? 'wh.part.archivedToast' : 'wh.part.unarchivedToast', { name: title.value }))
    },
  })
}
function onAction(key: string) {
  if (key === 'archive') setArchived(true)
  else if (key === 'unarchive') setArchived(false)
  else if (key === 'delete') {
    // B-PARTS-12: a part that lies anywhere, or that an order or an invoice names, is never deleted — archiving is offered
    serverRefusal.value = props.places.length ? '' : (props.deleteRefused ?? '')
    if (props.places.length || props.deleteRefused) refusedOpen.value = true
    else confirmDelete.value = true
  }
}
function destroy() {
  deleting.value = true
  const n = title.value
  router.delete(`/warehouse/parts/${props.part.id}`, {
    onSuccess: () => toasts.show('success', t('wh.part.deleted', { name: n })),
    onError: (e) => {
      // B-TOAST-3: the server's reason (stock put there meanwhile) stays on screen — the refused window
      confirmDelete.value = false
      refusedOpen.value = true
      serverRefusal.value = e.part ?? Object.values(e)[0] ?? ''
    },
    onFinish: () => (deleting.value = false),
  })
}
const placesList = computed(() => props.places.map(placeName).join(', '))
</script>

<template>
  <Head :title="title" />
  <div class="page-header d-print-none">
    <div class="container-xl">
      <div class="d-flex flex-wrap align-items-end gap-3">
        <div class="flex-fill min-w-0" style="flex-basis: 260px">
          <ol class="breadcrumb breadcrumb-arrows tb-crumbs mb-1" aria-label="breadcrumb">
            <li class="breadcrumb-item"><Link href="/admin">{{ t('nav.home') }}</Link></li>
            <li class="breadcrumb-item"><Link :href="listUrl">{{ t('wh.title') }}</Link></li>
            <li class="breadcrumb-item"><Link :href="listUrl">{{ t('wh.tabs.parts') }}</Link></li>
          </ol>
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h2 class="page-title lh-sm">{{ title }}</h2>
            <TBadge :tone="STATE_TONE[state]">{{ t(`wh.state.${state}`) }}</TBadge>
            <TBadge v-if="part.is_archived" tone="gray">{{ t('wh.state.archived') }}</TBadge>
          </div>
        </div>
        <div class="btn-list flex-nowrap" :class="{ 'w-100': phone }">
          <TIconButton :icon="IconArrowLeft" :label="t('wh.back')" @click="pressNavigate($event, listUrl)" />
          <TButton v-if="can('warehouse.parts.manage')" :icon="IconPencil" @click="formOpen = true">{{ t('wh.edit') }}</TButton>
          <TMenu v-if="actions.length" :actions="actions" :label="t('wh.more')" @select="onAction" />
          <TButton v-if="can('warehouse.stock.receive')" variant="main" class="flex-fill" :icon="IconPackageImport" @click="putOpen = true">{{ t('wh.put') }}</TButton>
        </div>
      </div>
    </div>
  </div>

  <div class="page-body">
    <div class="container-xl">
      <div class="d-flex gap-3 align-items-start" :class="desktop ? 'flex-row' : 'flex-column'">
        <div class="card flex-fill min-w-0" :class="{ 'w-100': !desktop }" style="flex-basis: 460px">
          <div class="card-header">
            <h3 class="card-title">{{ t('wh.part.where') }}</h3>
            <span class="ms-auto text-secondary tb-num">{{ t('wh.nPlaces', { n: places.length }) }}</span>
          </div>
          <div v-if="places.length && phone" class="list-group list-group-flush">
            <div v-for="p in places" :key="p.id" class="list-group-item" :class="lit.cls(p.id)">
              <div class="d-flex align-items-center gap-2">
                <span class="avatar avatar-sm tb-wh-avatar"><component :is="p.cell ? IconBox : IconMapPin" :size="16" aria-hidden="true" /></span>
                <div class="flex-fill min-w-0">
                  <Link v-if="p.cell" :href="`/warehouse/places?cell=${p.cell.id}`" class="font-monospace fw-medium">{{ p.cell.full_code }}</Link>
                  <Link v-else-if="p.description" :href="`/warehouse/places?description=${p.description.id}`" class="fw-medium text-reset">{{ p.description.text }}</Link>
                  <span v-else class="fw-medium">{{ t('wh.move.noPlace') }}</span>
                  <div class="text-secondary small">{{ p.cell ? t('wh.part.rack', { code: rackOf(p.cell.full_code) }) : p.description ? t('wh.part.outside') : t('wh.unsorted.sub') }}</div>
                </div>
                <TBadge v-if="fresh === p.id" tone="green">{{ t('wh.newBadge') }}</TBadge>
                <div class="tb-num fw-bold text-nowrap">{{ qty(p.quantity, part.unit) }}</div>
              </div>
              <div class="d-flex gap-2 mt-2 tb-under-avatar-sm">
                <TButton v-if="can('warehouse.stock.adjust')" size="sm" @click="change(p)">{{ t('wh.part.change') }}</TButton>
                <TButton v-if="can('warehouse.stock.move')" size="sm" @click="move(p)">{{ t('wh.part.move') }}</TButton>
              </div>
            </div>
            <div class="list-group-item d-flex align-items-center gap-2 flex-wrap">
              <span class="fw-bold">{{ t('wh.part.total') }}</span>
              <span class="text-secondary">· {{ t('wh.part.min') }} {{ qty(part.min_stock, part.unit) }}</span>
              <span class="ms-auto tb-num fw-bold text-nowrap">{{ qty(part.total, part.unit) }}</span>
              <TBadge :tone="STATE_TONE[state]">{{ t(`wh.state.${state}`) }}</TBadge>
            </div>
          </div>
          <div v-else-if="places.length" class="table-responsive">
            <table class="table table-vcenter card-table mb-0">
              <thead>
                <tr>
                  <th style="width: 52%">{{ t('wh.part.place') }}</th>
                  <th class="text-end" style="width: 18%">{{ t('wh.part.qty') }}</th>
                  <th class="text-end" style="width: 30%"><span class="visually-hidden">{{ t('ui.actions') }}</span></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="p in places" :key="p.id" :class="lit.cls(p.id)">
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <span class="avatar avatar-sm tb-wh-avatar"><component :is="p.cell ? IconBox : IconMapPin" :size="16" aria-hidden="true" /></span>
                      <div class="min-w-0">
                        <Link v-if="p.cell" :href="`/warehouse/places?cell=${p.cell.id}`" class="font-monospace fw-medium">{{ p.cell.full_code }}</Link>
                        <Link v-else-if="p.description" :href="`/warehouse/places?description=${p.description.id}`" class="fw-medium text-reset">{{ p.description.text }}</Link>
                        <span v-else class="fw-medium">{{ t('wh.move.noPlace') }}</span>
                        <div class="text-secondary small">{{ p.cell ? t('wh.part.rack', { code: rackOf(p.cell.full_code) }) : p.description ? t('wh.part.outside') : t('wh.unsorted.sub') }}</div>
                      </div>
                      <TBadge v-if="fresh === p.id" tone="green">{{ t('wh.newBadge') }}</TBadge>
                    </div>
                  </td>
                  <td class="text-end tb-num fw-bold text-nowrap">{{ qty(p.quantity, part.unit) }}</td>
                  <td class="text-end">
                    <div class="btn-list justify-content-end" :class="{ 'flex-nowrap': !phone }">
                      <TButton v-if="can('warehouse.stock.adjust')" size="sm" @click="change(p)">{{ t('wh.part.change') }}</TButton>
                      <TButton v-if="can('warehouse.stock.move')" size="sm" @click="move(p)">{{ t('wh.part.move') }}</TButton>
                    </div>
                  </td>
                </tr>
              </tbody>
              <tfoot>
                <tr>
                  <th class="text-start">{{ t('wh.part.total') }} <span class="text-secondary fw-normal">· {{ t('wh.part.min') }} {{ qty(part.min_stock, part.unit) }}</span></th>
                  <td class="text-end tb-num fw-bold text-nowrap">{{ qty(part.total, part.unit) }}</td>
                  <td class="text-end"><TBadge :tone="STATE_TONE[state]">{{ t(`wh.state.${state}`) }}</TBadge></td>
                </tr>
              </tfoot>
            </table>
          </div>
          <TEmptyState v-else :icon="IconMapPinOff" :title="t('wh.part.noPlaces')" :text="t('wh.part.noPlacesText')">
            <TButton v-if="can('warehouse.stock.receive')" variant="main" @click="putOpen = true">{{ t('wh.put') }}</TButton>
          </TEmptyState>
        </div>

        <div class="card min-w-0" :class="{ 'w-100': !desktop }" style="flex: 0 1 380px">
          <div class="card-body d-flex flex-column gap-3">
            <div class="d-flex gap-3 align-items-center">
              <span class="avatar avatar-xl tb-wh-avatar" :style="part.image_url ? { backgroundImage: `url(${JSON.stringify(part.image_url)})` } : undefined">
                <component :is="icon" v-if="!part.image_url" :size="36" aria-hidden="true" />
              </span>
              <div class="min-w-0">
                <div class="text-secondary small">{{ secKind }}</div>
                <div v-if="otherName" class="fw-medium">{{ otherName }}</div>
              </div>
            </div>
            <div class="datagrid" style="--tblr-datagrid-item-width: 9rem">
              <div class="datagrid-item">
                <div class="datagrid-title">{{ t('wh.part.oem') }}</div>
                <div class="datagrid-content d-flex align-items-center gap-2 flex-wrap">
                  <span v-if="part.oem_code" class="font-monospace user-select-all">{{ part.oem_code }}</span>
                  <TBadge v-else tone="orange">{{ t('wh.code.none') }}</TBadge>
                  <TButton size="sm" @click="codeOpen = true">
                    {{ can('warehouse.parts.manage') ? (part.oem_code ? t('wh.code.change') : t('wh.code.add')) : t('wh.price.history') }}
                  </TButton>
                </div>
              </div>
              <div class="datagrid-item"><div class="datagrid-title">{{ t('wh.part.brand') }}</div><div class="datagrid-content">{{ part.brand || '—' }}</div></div>
              <div class="datagrid-item">
                <div class="datagrid-title">{{ t('wh.part.price') }}</div>
                <div class="datagrid-content d-flex align-items-center gap-2 flex-wrap">
                  <span class="tb-num">{{ money(part.sale_price) }}</span>
                  <TButton size="sm" @click="priceOpen = true">{{ can('warehouse.prices.manage') ? t('wh.price.change') : t('wh.price.history') }}</TButton>
                </div>
              </div>
              <div class="datagrid-item"><div class="datagrid-title">{{ t('wh.part.unit') }}</div><div class="datagrid-content">{{ unit(part.unit) }}</div></div>
            </div>
            <div>
              <div class="datagrid-title mb-1">{{ t('wh.part.otherCodes') }}</div>
              <div v-for="c in part.codes" :key="c.code" class="d-flex gap-2 align-items-baseline">
                <span class="font-monospace">{{ c.code }}</span><span class="text-secondary small">{{ t(`wh.codeTypes.${c.type}`) }}</span>
              </div>
              <div v-if="!part.codes.length" class="text-secondary">{{ t('wh.part.noCodes') }}</div>
            </div>
            <div>
              <div class="datagrid-title mb-2">{{ t('wh.part.fits') }}</div>
              <div class="d-flex flex-wrap gap-1">
                <span v-for="m in models" :key="m" class="badge bg-blue-lt">{{ m }}</span>
                <span v-if="!models.length" class="text-secondary">{{ t('wh.part.noModels') }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div v-if="!mvRows.length" class="card mt-3">
        <div class="card-header"><h3 class="card-title">{{ t('ex.mv.title') }}</h3></div>
        <div class="card-body text-secondary">{{ t('ex.mv.empty') }}</div>
      </div>
      <div v-else class="mt-3">
        <TDataTable :columns="mvCols" :rows="mvRows" row-key="key" :label="t('ex.mv.title')" :searchable="false" server-paged :stacked="phone">
          <template #header>
            <h3 class="card-title">{{ t('ex.mv.title') }}</h3>
            <span v-if="mvRows.length >= 30" class="ms-auto text-secondary small">{{ t('ex.mv.last', { n: mvRows.length }) }}</span>
          </template>
          <template #cell-kind="{ row }"><TBadge :tone="MV_TONE[row.kind]">{{ row.label }}</TBadge></template>
          <template #cell-no="{ row }"><Link v-if="row.href" :href="row.href" class="font-monospace fw-bold">{{ row.no }}</Link><span v-else class="font-monospace fw-bold">{{ row.no }}</span></template>
          <template #cell-what="{ row }"><span class="text-break">{{ row.what || '—' }}</span></template>
          <template #cell-qty="{ row }"><span class="fw-bold text-nowrap">{{ row.sign }}{{ qty(row.quantity, part.unit) }}</span></template>
          <template #cell-when="{ row }"><div>{{ row.who || '—' }}</div><div class="tb-num text-secondary small">{{ row.at }}</div></template>
          <template #item="{ row }">
            <div class="d-flex gap-2 align-items-center">
              <TBadge :tone="MV_TONE[row.kind]">{{ row.label }}</TBadge>
              <Link v-if="row.href" :href="row.href" class="font-monospace fw-bold">{{ row.no }}</Link><span v-else class="font-monospace fw-bold">{{ row.no }}</span>
              <span class="ms-auto tb-num fw-bold text-nowrap">{{ row.sign }}{{ qty(row.quantity, part.unit) }}</span>
            </div>
            <div class="small">{{ row.what || '—' }}</div>
            <div class="tb-num text-secondary small">{{ row.who }} · {{ row.at }}</div>
          </template>
        </TDataTable>
      </div>
    </div>
  </div>

  <PartForm v-model:open="formOpen" :part="part" :placed="places.length > 0" :sections="sections" :makes="makes" :units="units" :code-types="codeTypes" @change-code="codeOpen = true" />
  <EntryModal v-model:open="putOpen" :part="putPart" :places="places" :tree="tree ?? null" @need-tree="loadTree" @saved="(id) => saved(id)" />
  <PriceModal v-model:open="priceOpen" :part="pricePart" :history="priceHistory" />
  <CodeModal v-model:open="codeOpen" :part="codePart" :history="codeHistory" />
  <QtyModal v-model:open="qtyOpen" :place="current" :part-name="title" :unit="part.unit" :others="places" @saved="saved" />
  <MoveModal v-model:open="moveOpen" :place="current" :places="places" :part-name="title" :unit="part.unit" :tree="tree ?? null" @need-tree="loadTree" @saved="saved" />

  <TModal v-model:open="refusedOpen" size="sm" status="danger" :title="t('wh.part.refusedTitle')">
    <p>{{ serverRefusal || t('wh.part.refusedText', { name: title, places: placesList }) }}</p>
    <p class="text-secondary mb-0">{{ t('wh.part.refusedHint') }}</p>
    <template #footer="{ close }">
      <TButton @click="close">{{ t('wh.close') }}</TButton>
      <TButton v-if="!part.is_archived" variant="main" :icon="IconArchive" :loading="archiving" @click="setArchived(true)">{{ t('wh.part.archive') }}</TButton>
    </template>
  </TModal>
  <TConfirmDialog
    v-model:open="confirmDelete"
    :title="t('wh.part.deleteTitle', { name: title })"
    :text="t('wh.part.deleteText')"
    :confirm-label="t('wh.delete')"
    :loading="deleting"
    @confirm="destroy"
  />
</template>
