<script setup lang="ts">
/**
 * Պահեստ · Տեղեր (A1–A8, B1, B2 — the approved design, AS-003). The warehouse's name and address with «Խմբագրել» (A2);
 * the inner switch «Բջիջներ / Բջջից դուրս» (D-PX-975). Cells: the tree of rows → racks with their counts in words
 * (B-PLACES-2), «Գտնել բջիջը կոդով» (A8: «03-12» finds A-03-12, its rack opens — B-PLACES-9), «+ Շարք» (A3); beside it
 * the chosen rack's cells as tiles (A1, A7) or the chosen row's racks, with rename, deactivate (refused with the reason
 * and the busy cells before the press when stock lies there — B-PLACES-12) and «+ Բջիջներ» (A5) / «+ Դարակաշար» (A4).
 * A cell opens in a window (`?cell=` — its own URL, B-PAGE-1): what lies there, rename, deactivate (refused while it holds
 * stock — A6), «Տեղադրել պահեստամաս» there (D1 from a place — B-STOCK-1). Outside cells: the descriptions with their
 * counts (B1), the chosen one's parts, rename (B2), delete only when nothing lies there.
 * Desktop and tablet: the list and the chosen place side by side; a phone: one column (B-PLACES-8).
 * Rules carried: B-PLACES-1…13, B-TREE-* (TTree), B-GENERATOR-*, B-MODAL-*, B-CONFIRM-*, B-STATE-*, B-FEEDBACK-1.
 */
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import {
  IconBan,
  IconBox,
  IconBuildingWarehouse,
  IconLayoutGridAdd,
  IconMapPin,
  IconPackageImport,
  IconPencil,
  IconPlus,
  IconSearch,
} from '@tabler/icons-vue'
import {
  TBadge,
  TButton,
  TConfirmDialog,
  TEmptyState,
  TErrorState,
  TIconButton,
  TInput,
  TModal,
  TSegmented,
  TTree,
  useFlash,
  useToasts,
  vPress,
  type SegmentedOption,
  type TreeItem,
} from '@/ui'
import { useForm } from '@inertiajs/vue3'
import WarehouseFrame from '@/warehouse/WarehouseFrame.vue'
import LevelModal, { type LevelTarget } from '@/warehouse/LevelModal.vue'
import CellsModal from '@/warehouse/CellsModal.vue'
import EntryModal from '@/warehouse/EntryModal.vue'
import { cellHome, findCells, occupancy, rackFull } from '@/warehouse/logic'
import { isModifiedClick, pressNavigate } from '@/ui/navigate'
import { rememberList, useVisitState } from '@/warehouse/useVisitState'
import { useWh } from '@/warehouse/useWh'
import type { Content, Description, Section, TreeRack, TreeRow } from '@/warehouse/types'

const props = defineProps<{
  warehouse: { id: number; name: string; address: string | null }
  tree: TreeRow[]
  descriptions: Description[]
  openCell: { id: number; full_code: string; is_active: boolean; stock: Content[] } | null
  openDescription: { id: number; text: string; stock: Content[] } | null
  lowStockCount: number
  /** For a new part in a cell's entry window (E1, Q1 (a)); empty without the library's key. */
  sections: Section[]
}>()
const { t, name, qty, can } = useWh()
const toasts = useToasts()
const visit = useVisitState('/warehouse/places')
rememberList()
const manage = computed(() => can('warehouse.structure.manage'))

/* ── which list: cells or outside cells ── */
const mode = ref<'cells' | 'out'>(props.openDescription ? 'out' : 'cells')
const modes = computed<SegmentedOption[]>(() => [
  { value: 'cells', label: t('wh.places.cells') },
  { value: 'out', label: t('wh.places.outside'), count: props.descriptions.length },
])

/* ── the tree: rows → racks; the chosen node is a row or a rack ── */
const treeRef = ref<InstanceType<typeof TTree> | null>(null)
const nodes = computed<TreeItem[]>(() =>
  props.tree.map((r) => ({
    id: `r:${r.id}`,
    label: r.name ?? '',
    code: r.code,
    muted: !r.is_active,
    meta: r.is_active ? t('wh.nParts', { n: r.parts }) : t('wh.inactive'),
    children: r.racks.map((k) => ({
      id: `k:${k.id}`,
      label: k.name ?? '',
      code: rackFull(r, k),
      muted: !k.is_active,
      meta: k.is_active ? t('wh.nParts', { n: k.parts }) : t('wh.inactive'),
    })),
  })),
)
const firstRack = () => props.tree.find((r) => r.racks.length)?.racks[0]
const initial = (() => {
  if (props.openCell) {
    const home = cellHome(props.tree, props.openCell.id)
    if (home) return `k:${home.rack.id}`
  }
  const r = firstRack()
  return r ? `k:${r.id}` : props.tree[0] ? `r:${props.tree[0].id}` : null
})()
const chosen = ref<string | null>(initial)
const chosenRow = computed<TreeRow | null>(() => {
  if (!chosen.value) return null
  const id = Number(chosen.value.slice(2))
  if (chosen.value.startsWith('r:')) return props.tree.find((r) => r.id === id) ?? null
  return props.tree.find((r) => r.racks.some((k) => k.id === id)) ?? null
})
const chosenRack = computed<TreeRack | null>(() =>
  chosen.value?.startsWith('k:') ? (chosenRow.value?.racks.find((k) => k.id === Number(chosen.value!.slice(2))) ?? null) : null,
)
const rackCode = computed(() => (chosenRow.value && chosenRack.value ? rackFull(chosenRow.value, chosenRack.value) : ''))
onMounted(() => {
  if (chosen.value) treeRef.value?.reveal(chosen.value)
})

/* A8: the cells found by their code */
const cellQ = ref('')
const hits = computed(() => findCells(props.tree, cellQ.value))

/* ── the rack's cells as tiles; a cell opens in its window (its URL) ── */
const lit = useFlash()
const rackMeta = computed(() => {
  const r = chosenRack.value
  if (!r) return ''
  const busy = r.cells.filter((c) => c.parts > 0)
  return t('wh.places.rackMeta', { cells: r.cells.length, busy: busy.length, parts: busy.reduce((a, c) => a + c.parts, 0) })
})
function openCellWin(id: number) {
  router.get('/warehouse/places', { cell: id }, { preserveState: true, preserveScroll: true, replace: true, only: ['openCell'] })
}
function openHit(h: { id: number; rackId: number }) {
  chosen.value = `k:${h.rackId}`
  cellQ.value = ''
  void nextTick(() => treeRef.value?.reveal(`k:${h.rackId}`))
  openCellWin(h.id)
}

/* ── the cell's window (A7, A6) ── */
const cellOpen = ref(!!props.openCell)
watch(() => props.openCell?.id, (id) => {
  cellOpen.value = !!id
  cellView.value = 'view'
})
watch(cellOpen, (o) => {
  if (!o && props.openCell) router.get('/warehouse/places', {}, { preserveState: true, preserveScroll: true, replace: true, only: ['openCell'] })
})
const cellView = ref<'view' | 'rename' | 'refused'>('view')
const cellHomeNow = computed(() => (props.openCell ? cellHome(props.tree, props.openCell.id) : null))
/** A part goes only into a cell that is on, in a rack and a row that are on (AS-002's rule). */
const cellUsable = computed(() => !!props.openCell?.is_active && !!cellHomeNow.value?.rack.is_active && !!cellHomeNow.value?.row.is_active)
const renameForm = useForm({ code: '' })
function startRename() {
  renameForm.defaults({ code: props.openCell?.full_code.split('-').pop() ?? '' })
  renameForm.reset()
  renameForm.clearErrors()
  cellView.value = 'rename'
}
function saveRename() {
  if (!props.openCell) return
  renameForm.put(`/warehouse/cells/${props.openCell.id}`, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      toasts.show('success', t('wh.saved'))
      cellView.value = 'view'
    },
  })
}
const putCell = ref<{ id: number; full_code: string } | null>(null)
const putOpen = ref(false)
function putHere() {
  if (!props.openCell) return
  putCell.value = { id: props.openCell.id, full_code: props.openCell.full_code }
  cellOpen.value = false
  void nextTick(() => (putOpen.value = true))
}
function afterPut() {
  router.reload({ only: ['tree', 'descriptions', 'lowStockCount'] })
}

/* ── switching a place off / on (A3, A4, A6): refused before the press while stock lies there (B-PLACES-12) ── */
type Off = { kind: 'row' | 'rack' | 'cell'; id: number; code: string; cells: number; parts: number; codes: string[] }
const refused = ref<Off | null>(null)
const refusedOpen = ref(false)
const serverRefusal = ref('')
const confirmOff = ref<Off | null>(null)
const confirmOffOpen = ref(false)
const switching = ref(false)
function askOff(o: Off) {
  serverRefusal.value = ''
  if (o.parts > 0) {
    if (o.kind === 'cell') cellView.value = 'refused'
    else {
      refused.value = o
      refusedOpen.value = true
    }
    return
  }
  confirmOff.value = o
  confirmOffOpen.value = true
}
function setActive(kind: Off['kind'], id: number, on: boolean) {
  switching.value = true
  router.put(`/warehouse/${kind}s/${id}/active`, { is_active: on }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      confirmOffOpen.value = false
      toasts.show('success', t('wh.saved'))
    },
    onError: (e) => {
      // B-TOAST-3: the reason stays on screen — the refused window says it (a change made meanwhile by someone else)
      confirmOffOpen.value = false
      serverRefusal.value = e.is_active ?? Object.values(e)[0] ?? t('ui.errorTitle')
      refused.value = null
      refusedOpen.value = true
    },
    onFinish: () => (switching.value = false),
  })
}
const rowOff = (r: TreeRow): Off => ({ kind: 'row', id: r.id, code: r.code, ...occupancy(r.racks) })
const rackOff = (r: TreeRow, k: TreeRack): Off => ({ kind: 'rack', id: k.id, code: rackFull(r, k), ...occupancy([k]) })

/* ── the windows of the structure ── */
const levelOpen = ref(false)
const level = ref<LevelTarget | null>(null)
function newRow() {
  level.value = { kind: 'row', row: null }
  levelOpen.value = true
}
function newRack(row: TreeRow | null) {
  level.value = { kind: 'rack', rowId: row?.id ?? null, rack: null }
  levelOpen.value = true
}
function editRow(r: TreeRow) {
  level.value = { kind: 'row', row: r }
  levelOpen.value = true
}
function editRack(r: TreeRow, k: TreeRack) {
  level.value = { kind: 'rack', rowId: r.id, rack: { id: k.id, code: k.code, name: k.name } }
  levelOpen.value = true
}
function levelSaved(id: number | null) {
  if (id && level.value?.kind === 'rack' && !level.value.rack) {
    chosen.value = `k:${id}`
    void nextTick(() => treeRef.value?.reveal(`k:${id}`))
  } else if (id && level.value?.kind === 'row' && !level.value.row) chosen.value = `r:${id}`
}
const cellsOpen = ref(false)
function cellsSaved(created: string[]) {
  void nextTick(() => lit.flash(created))
}

/* A2: the warehouse */
const whOpen = ref(false)
const whForm = useForm({ name: '', address: '' })
function editWarehouse() {
  whForm.defaults({ name: props.warehouse.name, address: props.warehouse.address ?? '' })
  whForm.reset()
  whForm.clearErrors()
  whOpen.value = true
}
function saveWarehouse() {
  whForm.put('/warehouse/warehouse', {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      toasts.show('success', t('wh.saved'))
      whOpen.value = false
    },
  })
}

/* ── outside cells (B1, B2) ── */
function pickDesc(id: number) {
  router.get('/warehouse/places', { description: id }, { preserveState: true, preserveScroll: true, replace: true, only: ['openDescription'] })
}
const descNow = computed(() => props.descriptions.find((d) => d.id === props.openDescription?.id) ?? null)
watch(mode, (m) => {
  if (m === 'out' && !props.openDescription && props.descriptions[0]) pickDesc(props.descriptions[0].id)
})
const descOpen = ref(false)
const descForm = useForm({ text: '' })
function renameDesc() {
  descForm.defaults({ text: props.openDescription?.text ?? '' })
  descForm.reset()
  descForm.clearErrors()
  descOpen.value = true
}
function saveDesc() {
  if (!props.openDescription) return
  descForm.put(`/warehouse/descriptions/${props.openDescription.id}`, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      toasts.show('success', t('wh.saved'))
      descOpen.value = false
    },
  })
}
const confirmDesc = ref(false)
const deletingDesc = ref(false)
function deleteDesc() {
  if (!props.openDescription) return
  deletingDesc.value = true
  router.delete(`/warehouse/descriptions/${props.openDescription.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      toasts.show('success', t('wh.saved'))
      confirmDesc.value = false
    },
    onError: (e) => {
      confirmDesc.value = false
      serverRefusal.value = e.text ?? Object.values(e)[0] ?? t('ui.errorTitle')
      refused.value = null
      refusedOpen.value = true
    },
    onFinish: () => (deletingDesc.value = false),
  })
}
const contentLine = (c: Content) => [c.part.codes[0], c.part.brand].filter(Boolean).join(' · ')
</script>

<template>
  <WarehouseFrame tab="places" :low-count="lowStockCount">
    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
      <IconBuildingWarehouse :size="20" class="text-secondary" aria-hidden="true" />
      <div class="flex-fill min-w-0">
        <span class="fw-bold">{{ warehouse.name }}</span><span v-if="warehouse.address" class="text-secondary"> · {{ warehouse.address }}</span>
      </div>
      <TButton v-if="manage" size="sm" :icon="IconPencil" @click="editWarehouse">{{ t('wh.places.edit') }}</TButton>
    </div>

    <div v-if="visit.error.value && !tree.length" class="card">
      <TErrorState :title="t('wh.places.errTitle')" @retry="visit.retry" />
    </div>
    <div v-else-if="!tree.length" class="card">
      <TEmptyState :icon="IconLayoutGridAdd" :title="t('wh.places.emptyTitle')" :text="t('wh.places.emptyText')">
        <TButton v-if="manage" variant="main" :icon="IconPlus" @click="newRow">{{ t('wh.places.addRow') }}</TButton>
      </TEmptyState>
    </div>

    <div v-else class="tb-places">
      <!-- the list: the tree, the found cells, or the descriptions -->
      <div class="card tb-places-side">
        <div class="card-header d-flex flex-column align-items-stretch gap-2">
          <TSegmented v-model="mode" :options="modes" :label="t('wh.places.kind')" />
          <div v-if="mode === 'cells'" class="d-flex gap-2 align-items-start">
            <div class="flex-fill min-w-0">
              <TInput v-model="cellQ" type="search" :icon="IconSearch" :placeholder="t('wh.places.findCellPh')" :id="'find-cell'" :aria-label="t('wh.places.findCell')" />
            </div>
            <TButton v-if="manage" :icon="IconPlus" @click="newRow">{{ t('wh.places.row') }}</TButton>
          </div>
        </div>
        <template v-if="mode === 'cells'">
          <div v-if="cellQ.trim()" class="list-group list-group-flush">
            <div class="list-group-item text-secondary small py-2">{{ t('wh.places.found', { q: cellQ, n: hits.length }) }}</div>
            <a
              v-for="h in hits"
              :key="h.id"
              v-press.tint
              :href="`/warehouse/places?cell=${h.id}`"
              class="list-group-item list-group-item-action d-flex align-items-center gap-2"
              @click="!isModifiedClick($event) && ($event.preventDefault(), openHit(h))"
            >
              <IconBox :size="18" class="text-secondary" aria-hidden="true" />
              <span class="font-monospace fw-medium">{{ h.hit[0] }}<mark class="px-0">{{ h.hit[1] }}</mark>{{ h.hit[2] }}</span>
              <span class="text-secondary small flex-fill text-truncate">{{ h.rackName }}</span>
              <span class="text-secondary small tb-num">{{ h.parts ? t('wh.nParts', { n: h.parts }) : t('wh.places.empty') }}</span>
            </a>
          </div>
          <div v-else class="p-2">
            <TTree ref="treeRef" v-model="chosen" :nodes="nodes" :label="t('wh.places.treeLabel')" :storage-key="`wh-places-${warehouse.id}`" />
          </div>
        </template>
        <template v-else>
          <div v-if="descriptions.length" class="list-group list-group-flush">
            <a
              v-for="d in descriptions"
              :key="d.id"
              v-press.tint
              :href="`/warehouse/places?description=${d.id}`"
              class="list-group-item list-group-item-action d-flex align-items-center gap-2"
              :class="{ active: openDescription?.id === d.id }"
              :aria-current="openDescription?.id === d.id ? 'true' : undefined"
              @click="!isModifiedClick($event) && ($event.preventDefault(), pickDesc(d.id))"
            >
              <IconMapPin :size="18" class="text-secondary" aria-hidden="true" />
              <span class="flex-fill min-w-0">{{ d.text }}</span>
              <span class="text-secondary small tb-num text-nowrap">{{ t('wh.nParts', { n: d.parts }) }}</span>
            </a>
          </div>
          <div v-else class="card-body text-secondary">{{ t('wh.places.descEmpty') }}</div>
          <div class="card-footer text-secondary small">{{ t('wh.places.descNote') }}</div>
        </template>
      </div>

      <!-- the chosen place -->
      <div class="tb-places-main">
        <template v-if="mode === 'cells'">
          <div v-if="chosenRack && chosenRow" class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
              <div class="flex-fill min-w-0" style="flex-basis: 200px">
                <div class="text-secondary small">{{ t('wh.places.rack') }}</div>
                <div class="d-flex gap-2 align-items-baseline flex-wrap">
                  <span class="font-monospace fw-bold fs-3">{{ rackCode }}</span>
                  <span class="fw-medium">{{ chosenRack.name }}</span>
                  <TBadge v-if="!chosenRack.is_active" tone="gray">{{ t('wh.inactive') }}</TBadge>
                </div>
              </div>
              <div v-if="manage" class="btn-list">
                <TIconButton :icon="IconPencil" :label="t('wh.rename')" @click="editRack(chosenRow, chosenRack)" />
                <TButton v-if="chosenRack.is_active" variant="danger" @click="askOff(rackOff(chosenRow, chosenRack))">{{ t('wh.deactivate') }}</TButton>
                <TButton v-else :loading="switching" @click="setActive('rack', chosenRack.id, true)">{{ t('wh.activate') }}</TButton>
                <TButton variant="main" :icon="IconPlus" @click="cellsOpen = true">{{ t('wh.places.cellsBtn') }}</TButton>
              </div>
            </div>
            <div class="card-body">
              <div class="text-secondary small mb-2">{{ rackMeta }}</div>
              <div v-if="chosenRack.cells.length" class="tb-tiles">
                <button
                  v-for="c in chosenRack.cells"
                  :key="c.id"
                  v-press
                  type="button"
                  class="tb-tile"
                  :class="[{ 'is-empty': !c.parts, 'is-off': !c.is_active, 'is-selected': openCell?.id === c.id }, lit.cls(c.full_code)]"
                  @click="openCellWin(c.id)"
                >
                  <span class="font-monospace fw-bold small">{{ c.full_code }}</span>
                  <span class="text-secondary small">{{ !c.is_active ? t('wh.inactive') : c.parts ? t('wh.nParts', { n: c.parts }) : t('wh.places.empty') }}</span>
                </button>
              </div>
              <div v-else class="text-secondary">{{ t('wh.places.noCells') }}</div>
            </div>
          </div>
          <div v-else-if="chosenRow" class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
              <div class="flex-fill min-w-0">
                <div class="text-secondary small">{{ t('wh.places.row') }}</div>
                <div class="d-flex gap-2 align-items-baseline flex-wrap">
                  <span class="font-monospace fw-bold fs-3">{{ chosenRow.code }}</span>
                  <span class="fw-medium">{{ chosenRow.name }}</span>
                  <TBadge v-if="!chosenRow.is_active" tone="gray">{{ t('wh.inactive') }}</TBadge>
                </div>
              </div>
              <div v-if="manage" class="btn-list">
                <TIconButton :icon="IconPencil" :label="t('wh.places.renameRow')" @click="editRow(chosenRow)" />
                <TButton v-if="chosenRow.is_active" variant="danger" @click="askOff(rowOff(chosenRow))">{{ t('wh.deactivate') }}</TButton>
                <TButton v-else :loading="switching" @click="setActive('row', chosenRow.id, true)">{{ t('wh.activate') }}</TButton>
                <TButton variant="main" :icon="IconPlus" @click="newRack(chosenRow)">{{ t('wh.places.newRack') }}</TButton>
              </div>
            </div>
            <div class="card-body">
              <div class="tb-tiles">
                <button v-for="k in chosenRow.racks" :key="k.id" v-press type="button" class="tb-tile" :class="{ 'is-off': !k.is_active }" @click="chosen = `k:${k.id}`">
                  <span class="font-monospace fw-bold small">{{ rackFull(chosenRow, k) }}</span>
                  <span class="small text-truncate w-100">{{ k.name }}</span>
                  <span class="text-secondary small">{{ t('wh.nParts', { n: k.parts }) }}</span>
                </button>
              </div>
            </div>
          </div>
          <div v-else class="card"><div class="card-body text-secondary">{{ t('wh.places.pickRack') }}</div></div>
        </template>

        <template v-else>
          <div v-if="openDescription" class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
              <div class="flex-fill min-w-0" style="flex-basis: 220px">
                <div class="text-secondary small">{{ t('wh.places.outsideTitle') }}</div>
                <div class="fw-bold fs-3">{{ openDescription.text }}</div>
              </div>
              <div v-if="manage" class="btn-list">
                <TButton :icon="IconPencil" @click="renameDesc">{{ t('wh.rename') }}</TButton>
                <TButton variant="danger" :disabled="openDescription.stock.length > 0" @click="confirmDesc = true">{{ t('wh.delete') }}</TButton>
              </div>
            </div>
            <div v-if="openDescription.stock.length && manage" class="text-secondary small px-3 pt-2">{{ t('wh.places.descDelNote', { n: openDescription.stock.length }) }}</div>
            <div v-if="openDescription.stock.length" class="list-group list-group-flush">
              <a
                v-for="c in openDescription.stock"
                :key="c.id"
                v-press.tint
                :href="`/warehouse/parts/${c.part.id}`"
                class="list-group-item list-group-item-action d-flex gap-3 align-items-center"
                @click="pressNavigate($event, `/warehouse/parts/${c.part.id}`)"
              >
                <span class="avatar avatar-sm tb-wh-avatar"><IconMapPin :size="16" aria-hidden="true" /></span>
                <div class="flex-fill min-w-0">
                  <div class="fw-medium">{{ name(c.part) }}</div>
                  <div class="font-monospace text-secondary small">{{ contentLine(c) }}</div>
                </div>
                <div class="tb-num fw-bold text-nowrap">{{ qty(c.quantity, c.part.unit) }}</div>
              </a>
            </div>
            <div v-else class="card-body text-secondary">{{ t('wh.places.descNothing') }}</div>
          </div>
          <div v-else class="card"><div class="card-body text-secondary">{{ descNow ? '' : t('wh.places.pickDesc') }}</div></div>
        </template>
      </div>
    </div>

    <!-- A7 / A6: a cell -->
    <TModal v-model:open="cellOpen" :title="openCell ? t('wh.cell.title', { code: openCell.full_code }) : ''" :dirty="cellView === 'rename' && renameForm.isDirty">
      <template v-if="openCell">
        <div v-if="cellView === 'refused'" class="alert alert-danger d-flex gap-2" role="alert">
          <IconBan :size="20" class="flex-shrink-0" />
          <div>
            <div class="fw-bold">{{ t('wh.refuse.cellTitle', { code: openCell.full_code }) }}</div>
            <div>{{ t('wh.refuse.cellText', { n: openCell.stock.length }) }}</div>
          </div>
        </div>
        <form v-if="cellView === 'rename'" id="tb-cell-rename" novalidate @submit.prevent="saveRename">
          <TInput v-model="renameForm.code" :label="t('wh.cell.code')" :error="renameForm.errors.code" :hint="t('wh.cell.renameHint')" autofocus />
        </form>
        <template v-else>
          <div class="text-secondary mb-3">
            {{ t('wh.cell.lead', { rack: cellHomeNow ? rackFull(cellHomeNow.row, cellHomeNow.rack) : '', name: cellHomeNow?.rack.name ? ` · ${cellHomeNow.rack.name}` : '', n: openCell.stock.length }) }}
          </div>
          <div v-if="openCell.stock.length" class="list-group">
            <a
              v-for="c in openCell.stock"
              :key="c.id"
              v-press.tint
              :href="`/warehouse/parts/${c.part.id}`"
              class="list-group-item list-group-item-action d-flex gap-3 align-items-center"
              @click="pressNavigate($event, `/warehouse/parts/${c.part.id}`)"
            >
              <span class="avatar avatar-sm tb-wh-avatar"><IconBox :size="16" aria-hidden="true" /></span>
              <div class="flex-fill min-w-0">
                <div class="fw-medium">{{ name(c.part) }}</div>
                <div class="font-monospace text-secondary small">{{ c.part.codes.join(' · ') }}</div>
              </div>
              <div class="tb-num fw-bold text-nowrap">{{ qty(c.quantity, c.part.unit) }}</div>
            </a>
          </div>
          <div v-else class="text-secondary text-center p-3 border border-dashed rounded">{{ t('wh.cell.empty') }}</div>
        </template>
      </template>
      <template #footer="{ close }">
        <template v-if="cellView === 'rename'">
          <TButton :disabled="renameForm.processing" @click="cellView = 'view'">{{ t('wh.cancel') }}</TButton>
          <TButton variant="main" type="submit" form="tb-cell-rename" :loading="renameForm.processing">{{ t('wh.save') }}</TButton>
        </template>
        <template v-else-if="openCell">
          <template v-if="manage">
            <TButton
              v-if="openCell.is_active"
              variant="danger"
              class="me-auto"
              @click="askOff({ kind: 'cell', id: openCell.id, code: openCell.full_code, cells: 1, parts: openCell.stock.length, codes: [openCell.full_code] })"
            >{{ t('wh.deactivate') }}</TButton>
            <TButton v-else class="me-auto" :loading="switching" @click="setActive('cell', openCell.id, true)">{{ t('wh.activate') }}</TButton>
            <TButton @click="startRename">{{ t('wh.rename') }}</TButton>
          </template>
          <TButton @click="close">{{ t('wh.close') }}</TButton>
          <TButton v-if="cellUsable && can('warehouse.stock.receive')" variant="main" :icon="IconPackageImport" @click="putHere">{{ t('wh.cell.putHere') }}</TButton>
        </template>
      </template>
    </TModal>

    <!-- A3 / A4 refused before the press -->
    <TModal v-model:open="refusedOpen" size="sm" status="danger" :title="refused ? (refused.kind === 'row' ? t('wh.refuse.rowTitle', { code: refused.code }) : t('wh.refuse.rackTitle', { code: refused.code })) : t('wh.refuse.title')">
      <p v-if="serverRefusal" class="mb-0">{{ serverRefusal }}</p>
      <template v-else-if="refused">
        <p>{{ t('wh.refuse.text', { cells: refused.cells, parts: refused.parts }) }}</p>
        <p class="text-secondary">{{ t('wh.refuse.hint') }}</p>
        <div class="d-flex flex-wrap gap-1">
          <span v-for="c in refused.codes" :key="c" class="badge bg-secondary-lt font-monospace">{{ c }}</span>
        </div>
      </template>
      <template #footer="{ close }"><TButton @click="close">{{ t('wh.close') }}</TButton></template>
    </TModal>
    <TConfirmDialog
      v-model:open="confirmOffOpen"
      :title="confirmOff ? t('wh.confirmOff.title', { what: confirmOff.code }) : ''"
      :text="t('wh.confirmOff.text')"
      :confirm-label="t('wh.confirmOff.ok')"
      :loading="switching"
      @confirm="confirmOff && setActive(confirmOff.kind, confirmOff.id, false)"
    />

    <!-- A2 -->
    <TModal v-model:open="whOpen" size="sm" :title="t('wh.wh.title')" :dirty="whForm.isDirty" :close-on-outside="false">
      <form id="tb-wh-form" novalidate @submit.prevent="saveWarehouse">
        <TInput v-model="whForm.name" :label="t('wh.wh.name')" :error="whForm.errors.name" required autofocus />
        <TInput v-model="whForm.address" :label="t('wh.wh.address')" :error="whForm.errors.address" />
      </form>
      <template #footer="{ close }">
        <TButton @click="close">{{ t('wh.cancel') }}</TButton>
        <TButton variant="main" type="submit" form="tb-wh-form" :loading="whForm.processing">{{ t('wh.save') }}</TButton>
      </template>
    </TModal>

    <!-- B2 -->
    <TModal v-model:open="descOpen" size="sm" :title="t('wh.desc.renameTitle')" :dirty="descForm.isDirty" :close-on-outside="false">
      <form id="tb-desc-form" novalidate @submit.prevent="saveDesc">
        <TInput
          v-model="descForm.text"
          :label="t('wh.desc.text')"
          :error="descForm.errors.text"
          :hint="t('wh.desc.hint', { n: openDescription?.stock.length ?? 0 })"
          required
          autofocus
        />
      </form>
      <template #footer="{ close }">
        <TButton @click="close">{{ t('wh.cancel') }}</TButton>
        <TButton variant="main" type="submit" form="tb-desc-form" :loading="descForm.processing">{{ t('wh.save') }}</TButton>
      </template>
    </TModal>
    <TConfirmDialog
      v-model:open="confirmDesc"
      :title="t('wh.desc.deleteTitle', { text: openDescription?.text ?? '' })"
      :text="t('wh.desc.deleteText')"
      :confirm-label="t('wh.delete')"
      :loading="deletingDesc"
      @confirm="deleteDesc"
    />

    <LevelModal v-model:open="levelOpen" :target="level" :rows="tree" @saved="levelSaved" />
    <CellsModal v-model:open="cellsOpen" :rack="chosenRack" :rack-code="rackCode" @saved="cellsSaved" />
    <EntryModal v-model:open="putOpen" :cell="putCell" :sections="sections" @saved="afterPut" />
  </WarehouseFrame>
</template>
