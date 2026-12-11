<script setup lang="ts">
/**
 * /ui § «Վարքագծեր» — every behaviour of the law live, its rule ids beside it (AS-001, program/design/behaviours.md):
 * the motion tokens, the press, the filter bar in the URL (web inline / phone sheet), rows in and out with the success
 * light, windows with the unsaved-changes guard, the toasts' slots, skeleton → content.
 */
import { computed, onBeforeUnmount, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconArrowsMove, IconDeviceFloppy, IconPlus, IconTrash } from '@tabler/icons-vue'
import {
  MOTION,
  TButton,
  TCard,
  TDataTable,
  TFilterBar,
  TIconButton,
  TInput,
  TModal,
  TSidePanel,
  TSkeleton,
  afterPress,
  holdChosen,
  prefersReducedMotion,
  useListQuery,
  useToasts,
  useUnsavedGuard,
  vPress,
  type Column,
  type FilterDef,
  type ListFilterValues,
} from '@/ui'
import { stockLevel } from '@/ui/logic/stock'
import { listUrl } from '@/ui/logic/query'
import { PARTS, SECTION_LABEL, type Part } from './demo'
import RuleIds from './RuleIds.vue'

const { locale } = useI18n()
const L = computed(() => (locale.value === 'en' ? 'en' : 'hy') as 'hy' | 'en')
const T = {
  title: { hy: 'Վարքագծեր և շարժում', en: 'Behaviours and motion' },
  intro: {
    hy: 'Ամեն բլոկի օրենքը (program/design/behaviours.md)՝ կենդանի։ Կողքի կոդերը կանոնների համարներն են։',
    en: 'The law of every block (program/design/behaviours.md), live. The codes beside each are its rule ids.',
  },
  tokens: { hy: 'Շարժման թոկեններ', en: 'Motion tokens' },
  play: { hy: 'Խաղարկել', en: 'Play' },
  reduced: { hy: 'Կրճատված շարժում', en: 'Reduced motion' },
  on: { hy: 'միացված է՝ ամեն ինչ կանգնած է', en: 'on — everything stands still' },
  off: { hy: 'անջատված է', en: 'off' },
  press: { hy: 'Սեղմում', en: 'Press' },
  pressNote: {
    hy: 'Կոճակը սեղմվում է 0.97, տողը՝ ներկվում։ Սալիկը բացում է էջը 150 մս հետո։ Enter / Space-ը նույնն են անում։',
    en: 'A button presses to 0.97, a row tints. A tile opens its page 150 ms later. Enter / Space do the same.',
  },
  tile: { hy: 'Պահեստ → Տեղեր', en: 'Warehouse → Places' },
  opened: { hy: 'Էջը բացվեց', en: 'The page opened' },
  rowA: { hy: 'Շարք A · 8 դարակ', en: 'Row A · 8 racks' },
  rowB: { hy: 'Շարք B · 6 դարակ', en: 'Row B · 6 racks' },
  save: { hy: 'Պահպանել', en: 'Save' },
  cancel: { hy: 'Չեղարկել', en: 'Cancel' },
  move: { hy: 'Տեղափոխել', en: 'Move' },
  remove: { hy: 'Ջնջել', en: 'Delete' },
  filters: { hy: 'Ֆիլտրեր՝ հասցեում', en: 'Filters in the URL' },
  filtersNote: {
    hy: 'Վեբում՝ տողում, ընտրվածները՝ չիպերով, «Մաքրել ֆիլտրերը»։ Հեռախոսում (< 600 px)՝ ամբողջ էկրանով պատուհան «Կիրառել · N»-ով։ Հասցեն փոխվում է՝ Back-ը վերադարձնում է։',
    en: 'On the web: inline, the chosen values as chips, «Clear filters». On a phone (< 600 px): a full-height sheet with «Apply · N». The URL changes; Back returns.',
  },
  section: { hy: 'Բաժին', en: 'Section' },
  brand: { hy: 'Արտադրող', en: 'Brand' },
  stock: { hy: 'Մնացորդ', en: 'Stock' },
  archive: { hy: 'Արխիվ', en: 'Archive' },
  active: { hy: 'Ակտիվ', en: 'Active' },
  archived: { hy: 'Արխիվացված', en: 'Archived' },
  all: { hy: 'Բոլորը', en: 'All' },
  inStock: { hy: 'Առկա է', en: 'In stock' },
  low: { hy: 'Քիչ է մնացել', en: 'Running low' },
  none: { hy: 'Չկա', en: 'Out of stock' },
  found: { hy: 'Գտնվեց', en: 'Found' },
  url: { hy: 'Հասցեն', en: 'The URL' },
  searchPh: { hy: 'Փնտրել պահեստամաս', en: 'Search a part' },
  rows: { hy: 'Տողեր՝ ավելացնել, հանել, լուսավորել', en: 'Rows: add, remove, light up' },
  rowsNote: {
    hy: 'Ձեր ստեղծած տողը մարում-հայտնվում է, ջնջածը՝ մարում. փոխված տողը 2 վ լուսավորվում է։ Որոնումը, ֆիլտրը և էջը տողերը փոխում են անմիջապես։',
    en: 'A row you create fades in, one you delete fades out; a changed row lights up for 2 s. A search, a filter or a page swaps rows at once.',
  },
  addRow: { hy: 'Ավելացնել տող', en: 'Add a row' },
  removeRow: { hy: 'Հանել վերջինը', en: 'Remove the last' },
  changeRow: { hy: 'Փոխել քանակը', en: 'Change a quantity' },
  windows: { hy: 'Պատուհաններ և չպահպանված փոփոխություններ', en: 'Windows and unsaved changes' },
  windowsNote: {
    hy: 'Գրեք ինչ-որ բան, հետո փակեք՝ ✕, Escape կամ «Չեղարկել». կհարցնի։ Escape-ը փակում է միայն վերևի շերտը։ Կողքի ցանկից այլ էջ անցնելիս կհարցնի էջի ձևը։',
    en: 'Type something, then close — ✕, Escape or «Cancel»: it asks. Escape closes the top layer only. Leaving for another page asks for the page form.',
  },
  openPanel: { hy: 'Բացել կողային պատուհանը', en: 'Open the side panel' },
  openModal: { hy: 'Բացել պատուհանը', en: 'Open the window' },
  panelTitle: { hy: 'Պահեստամասի խմբագրում', en: 'Edit the part' },
  modalTitle: { hy: 'Բջիջի անվանափոխում', en: 'Rename the cell' },
  name: { hy: 'Անուն', en: 'Name' },
  pageForm: { hy: 'Էջի ձև (useUnsavedGuard)', en: 'A page form (useUnsavedGuard)' },
  dirty: { hy: 'չպահպանված', en: 'unsaved' },
  clean: { hy: 'մաքուր', en: 'clean' },
  saved: { hy: 'Պահպանված է', en: 'Saved' },
  toasts: { hy: 'Ծանուցումների տեղերը', en: 'The toasts’ slots' },
  toastsNote: {
    hy: 'Մեկ տեսակից՝ մեկ ծանուցում, ընդհանուրը՝ առավելագույնը 3։ Նույն տեսակի նորը փոխարինում է հնին իր տեղում։',
    en: 'One toast per kind, three at most. A new one of the same kind replaces the old in its slot.',
  },
  three: { hy: 'Երեք «Պահպանված է» իրար հետևից', en: 'Three «Saved» in a row' },
  fourKinds: { hy: 'Չորս տեսակ', en: 'Four kinds' },
  loading: { hy: 'Կմախք → բովանդակություն', en: 'Skeleton → content' },
  loadingNote: {
    hy: 'Կմախքը երևում է 200 մս հետո, դանդաղ զարկում է 3 անգամ ու կանգնում. բովանդակությունը մարում-հայտնվում է։',
    en: 'The skeleton shows after 200 ms, pulses slowly three times and stops; the content fades in.',
  },
  load: { hy: 'Բեռնել', en: 'Load' },
  loaded: { hy: 'Յուղի ֆիլտր · 04152-YZZA1 · A-01-02 · 24 հատ', en: 'Oil filter · 04152-YZZA1 · A-01-02 · 24 pcs' },
}
const x = (k: keyof typeof T) => T[k][L.value]
const toasts = useToasts()
const reduced = ref(prefersReducedMotion())

/* ── tokens ── */
const tokenRows = Object.entries(MOTION).filter(([, ms]) => ms > 0)
const played = ref(false)

/* ── press ── */
let cancelTile: (() => void) | null = null
function openTile(e: MouseEvent) {
  cancelTile?.()
  holdChosen(e.currentTarget as Element)
  cancelTile = afterPress(() => toasts.show('info', x('opened'), x('tile')))
}
onBeforeUnmount(() => cancelTile?.())

/* ── filters in the URL ── */
const archivedIds = new Set(PARTS.filter((_, i) => i % 7 === 6).map((p) => p.id))
const defs = computed<FilterDef[]>(() => [
  { key: 'section', label: x('section'), options: Object.entries(SECTION_LABEL).map(([value, l]) => ({ value, label: l[L.value] })) },
  { key: 'brand', label: x('brand'), multiple: true, options: [...new Set(PARTS.map((p) => p.brand))].sort().map((b) => ({ value: b, label: b })) },
  {
    key: 'stock',
    label: x('stock'),
    multiple: true,
    options: [
      { value: 'in', label: x('inStock') },
      { value: 'low', label: x('low') },
      { value: 'none', label: x('none') },
    ],
  },
  {
    key: 'archive',
    label: x('archive'),
    default: ['active'],
    options: [
      { value: 'active', label: x('active') },
      { value: 'archived', label: x('archived') },
      { value: 'all', label: x('all') },
    ],
  },
])
const list = useListQuery(() => defs.value)
function matches(p: Part, v: ListFilterValues, q: string): boolean {
  const pick = (k: string) => v[k] ?? []
  const archive = pick('archive')[0] ?? 'active'
  if (archive === 'active' && archivedIds.has(p.id)) return false
  if (archive === 'archived' && !archivedIds.has(p.id)) return false
  if (pick('section').length && !pick('section').includes(p.section)) return false
  if (pick('brand').length && !pick('brand').includes(p.brand)) return false
  if (pick('stock').length && !pick('stock').includes(stockLevel(p.qty, p.min))) return false
  const s = q.trim().toLowerCase().replace(/[\s-]/g, '')
  return !s || `${p.name.hy} ${p.name.en}`.toLowerCase().includes(q.trim().toLowerCase()) || p.oem.toLowerCase().replace(/[\s-]/g, '').includes(s)
}
const found = computed(() => PARTS.filter((p) => matches(p, list.values.value, list.search.value)))
const countFor = (draft: ListFilterValues) => PARTS.filter((p) => matches(p, draft, list.search.value)).length
const shownUrl = computed(() => listUrl('/ui', defs.value, list.state.value))

/* ── rows in / out / lit ── */
const rows = ref<Part[]>(PARTS.slice(0, 4).map((p) => ({ ...p })))
const flash = ref<string[]>([])
const motionKeys = ref<string[]>([])
let added = 0
const rowColumns = computed<Column<Part>[]>(() => [
  { key: 'oem', label: 'OEM' },
  { key: 'name', label: x('name'), value: (r) => r.name[L.value] },
  { key: 'qty', label: x('stock'), numeric: true },
])
function addRow() {
  const src = PARTS[(4 + added++) % PARTS.length]!
  const row = { ...src, id: `new${added}` }
  motionKeys.value = [row.id]
  rows.value = [...rows.value, row]
  flash.value = [row.id]
}
function removeRow() {
  const last = rows.value[rows.value.length - 1]
  motionKeys.value = last ? [last.id] : []
  rows.value = rows.value.slice(0, -1)
}
function changeRow() {
  const i = Math.floor(rows.value.length / 2)
  const r = rows.value[i]
  if (!r) return
  rows.value = rows.value.map((x, j) => (j === i ? { ...x, qty: x.qty + 5 } : x))
  flash.value = [r.id]
}

/* ── windows and the guard ── */
const panelOpen = ref(false)
const modalOpen = ref(false)
const panelName = ref('')
const modalName = ref('A-03-12')
const panelDirty = computed(() => panelName.value.trim() !== '')
const modalDirty = computed(() => modalName.value.trim() !== 'A-03-12')
function openPanel() {
  panelName.value = ''
  panelOpen.value = true
}
function openModal() {
  modalName.value = 'A-03-12'
  modalOpen.value = true
}
function savePanel() {
  panelOpen.value = false
  toasts.show('success', x('saved'), panelName.value)
}
function saveModal() {
  modalOpen.value = false
  toasts.show('success', x('saved'), modalName.value)
}
const pageText = ref('')
const pageDirty = computed(() => pageText.value.trim() !== '')
const pageGuard = useUnsavedGuard(pageDirty)
function savePage() {
  pageText.value = ''
  pageGuard.release()
  toasts.show('success', x('saved'))
}

/* ── toasts ── */
function threeSaved() {
  ;[1, 2, 3].forEach((n, i) => setTimeout(() => toasts.show('success', `${x('saved')} · ${n}`), i * 400))
}
function fourKinds() {
  toasts.show('success', x('saved'))
  toasts.show('info', x('opened'))
  toasts.show('warning', x('low'))
  toasts.show('danger', x('none'))
}

/* ── skeleton → content ── */
const loadingDemo = ref(false)
let loadTimer: ReturnType<typeof setTimeout> | null = null
function load() {
  loadingDemo.value = true
  if (loadTimer) clearTimeout(loadTimer)
  loadTimer = setTimeout(() => (loadingDemo.value = false), 1400)
}
onBeforeUnmount(() => loadTimer && clearTimeout(loadTimer))
</script>

<template>
  <div id="behaviours" class="col-12">
    <h2 class="mb-1">{{ x('title') }}</h2>
    <p class="text-secondary mb-3">{{ x('intro') }}</p>
    <div class="row g-3">
      <!-- tokens -->
      <div class="col-12 col-lg-6">
        <TCard :title="x('tokens')">
          <template #actions><RuleIds :ids="['B-MOTION-1', 'B-MOTION-2', 'B-MOTION-3', 'B-MOTION-12']" /></template>
          <div v-for="[name, ms] in tokenRows" :key="name" class="tb-kit-token">
            <code class="tb-code">--motion-{{ name }}</code>
            <span class="tb-num text-secondary">{{ ms }} ms</span>
            <span class="tb-kit-track"><span class="tb-kit-dot" :class="{ 'is-on': played }" :style="{ transitionDuration: `var(--motion-${name})` }" /></span>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
            <TButton size="sm" @click="played = !played">{{ x('play') }}</TButton>
            <span class="text-secondary">{{ x('reduced') }}: {{ reduced ? x('on') : x('off') }}</span>
          </div>
        </TCard>
      </div>

      <!-- press -->
      <div class="col-12 col-lg-6">
        <TCard :title="x('press')" :subtitle="x('pressNote')">
          <template #actions><RuleIds :ids="['B-PRESS-1', 'B-PRESS-2', 'B-PRESS-4', 'B-PRESS-5', 'B-HOVER-1', 'B-FOCUS-1']" /></template>
          <div class="tb-kit-row mb-3">
            <TButton variant="main" :icon="IconDeviceFloppy">{{ x('save') }}</TButton>
            <TButton>{{ x('cancel') }}</TButton>
            <TButton variant="danger" :icon="IconTrash">{{ x('remove') }}</TButton>
            <TIconButton :icon="IconArrowsMove" :label="x('move')" />
          </div>
          <button v-press type="button" class="tb-kit-tile mb-3" @click="openTile">{{ x('tile') }} →</button>
          <div class="list-group">
            <button v-press.tint type="button" class="list-group-item list-group-item-action">{{ x('rowA') }}</button>
            <button v-press.tint type="button" class="list-group-item list-group-item-action">{{ x('rowB') }}</button>
          </div>
        </TCard>
      </div>

      <!-- filters in the URL -->
      <div class="col-12">
        <TCard :title="x('filters')" :subtitle="x('filtersNote')">
          <template #actions><RuleIds :ids="['B-FILTER-1', 'B-FILTER-4', 'B-FILTER-6', 'B-FILTER-9', 'B-FILTER-17', 'B-FILTER-21', 'B-FILTER-29', 'B-SEARCH-4']" /></template>
          <TFilterBar
            v-model:values="list.values.value"
            v-model:search="list.search.value"
            :filters="defs"
            :label="x('filters')"
            :search-placeholder="x('searchPh')"
            :count="countFor"
          />
          <p class="mt-3 mb-1">
            <strong>{{ x('found') }}: <span class="tb-num">{{ found.length }}</span></strong>
            <span class="text-secondary"> · {{ found.slice(0, 4).map((p) => p.name[L]).join(', ') }}{{ found.length > 4 ? '…' : '' }}</span>
          </p>
          <p class="m-0 text-secondary">{{ x('url') }}: <code class="tb-code">{{ shownUrl }}</code></p>
        </TCard>
      </div>

      <!-- rows -->
      <div class="col-12 col-lg-6">
        <h3 class="mb-1">{{ x('rows') }}</h3>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
          <RuleIds :ids="['B-ROW-7', 'B-ROW-8', 'B-ROW-9', 'B-FEEDBACK-1', 'B-FEEDBACK-2', 'B-NUMBER-1']" />
        </div>
        <p class="text-secondary">{{ x('rowsNote') }}</p>
        <div class="tb-kit-row mb-2">
          <TButton size="sm" :icon="IconPlus" @click="addRow">{{ x('addRow') }}</TButton>
          <TButton size="sm" @click="changeRow">{{ x('changeRow') }}</TButton>
          <TButton size="sm" variant="danger" @click="removeRow">{{ x('removeRow') }}</TButton>
        </div>
        <TDataTable :columns="rowColumns" :rows="rows" row-key="id" :label="x('rows')" :searchable="false" :page-size="8" :flash="flash" :motion-keys="motionKeys" />
      </div>

      <!-- windows and the guard -->
      <div class="col-12 col-lg-6">
        <TCard :title="x('windows')" :subtitle="x('windowsNote')">
          <template #actions><RuleIds :ids="['B-MODAL-7', 'B-MODAL-10', 'B-MODAL-12', 'B-DRAWER-8', 'B-GUARD-1', 'B-GUARD-2', 'B-GUARD-3', 'B-BASE-9', 'B-BASE-10']" /></template>
          <div class="tb-kit-row mb-3">
            <TButton @click="openPanel">{{ x('openPanel') }}</TButton>
            <TButton @click="openModal">{{ x('openModal') }}</TButton>
          </div>
          <div class="tb-kit-label">{{ x('pageForm') }} · {{ pageDirty ? x('dirty') : x('clean') }}</div>
          <div class="d-flex gap-2 align-items-start">
            <div class="flex-fill"><TInput v-model="pageText" :label="x('name')" /></div>
            <TButton class="mt-4" variant="main" :disabled="!pageDirty" @click="savePage">{{ x('save') }}</TButton>
          </div>
        </TCard>
      </div>

      <!-- toasts -->
      <div class="col-12 col-lg-6">
        <TCard :title="x('toasts')" :subtitle="x('toastsNote')">
          <template #actions><RuleIds :ids="['B-TOAST-2', 'B-TOAST-4', 'B-TOAST-8', 'B-TOAST-9']" /></template>
          <div class="tb-kit-row">
            <TButton @click="threeSaved">{{ x('three') }}</TButton>
            <TButton @click="fourKinds">{{ x('fourKinds') }}</TButton>
          </div>
        </TCard>
      </div>

      <!-- skeleton → content -->
      <div class="col-12 col-lg-6">
        <TCard :title="x('loading')" :subtitle="x('loadingNote')">
          <template #actions><RuleIds :ids="['B-STATE-4', 'B-STATE-5', 'B-STATE-11', 'B-MOTION-22']" /></template>
          <Transition name="tb-swap" mode="out-in">
            <TSkeleton v-if="loadingDemo" key="sk" :lines="2" />
            <p v-else key="ct" class="m-0">{{ x('loaded') }}</p>
          </Transition>
          <TButton class="mt-3" size="sm" :disabled="loadingDemo" @click="load">{{ x('load') }}</TButton>
        </TCard>
      </div>
    </div>

    <TSidePanel v-model:open="panelOpen" :title="x('panelTitle')" :dirty="panelDirty">
      <TInput v-model="panelName" :label="x('name')" autofocus />
      <template #footer="{ close }">
        <TButton @click="close">{{ x('cancel') }}</TButton>
        <TButton variant="main" :icon="IconDeviceFloppy" @click="savePanel">{{ x('save') }}</TButton>
      </template>
    </TSidePanel>
    <TModal v-model:open="modalOpen" :title="x('modalTitle')" :dirty="modalDirty" :close-on-outside="false">
      <TInput v-model="modalName" :label="x('name')" autofocus />
      <template #footer="{ close }">
        <TButton @click="close">{{ x('cancel') }}</TButton>
        <TButton variant="main" :icon="IconDeviceFloppy" @click="saveModal">{{ x('save') }}</TButton>
      </template>
    </TModal>
  </div>
</template>
