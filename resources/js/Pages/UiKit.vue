<script setup lang="ts">
/** /ui — every component of the kit in its states, light / dark, HY / EN: the owner's place to look at the kit; each
 *  card names the behaviour rules it carries (program/design/behaviours.md), and § «Վարքագծեր» shows them live (AS-001). */
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head } from '@inertiajs/vue3'
import {
  IconArrowsMove,
  IconDeviceFloppy,
  IconEdit,
  IconInfoCircle,
  IconMoon,
  IconPlus,
  IconSun,
  IconTrash,
  IconX,
} from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { usePrefs } from '@/stores/prefs'
import { setLocale, type Locale } from '@/i18n'
import {
  TAutocomplete,
  TBadge,
  TButton,
  TCard,
  TCheckbox,
  TCodeText,
  TConfirmDialog,
  TDataTable,
  TDeviceWidthLabel,
  TEmptyState,
  TErrorState,
  TFilterDropdown,
  TIconButton,
  TInput,
  TModal,
  TMoney,
  TMultiSelect,
  TPagination,
  TSegmented,
  TSelect,
  TSidePanel,
  TSkeleton,
  TStockState,
  TTabs,
  TTextarea,
  TTree,
  TSteps,
  TFileDrop,
  TTooltip,
  useToasts,
  type AcItem,
  type Column,
  type MenuAction,
  type TableFilter,
} from '@/ui'
import { stockLevel } from '@/ui/logic/stock'
import BehaviourDemos from '@/kit/BehaviourDemos.vue'
import RuleIds from '@/kit/RuleIds.vue'
import { MAKE_GROUPS, PARTS, SECTION_LABEL, supplierSource, TX, warehouseTree, type Part } from '@/kit/demo'

const { t, locale } = useI18n()
const prefs = usePrefs()
const toasts = useToasts()
const L = computed(() => (locale.value === 'en' ? 'en' : 'hy') as Locale)
const x = (k: keyof typeof TX) => (TX[k] as { hy: string; en: string })[L.value]
const xs = (k: keyof typeof TX) => (TX[k] as unknown as { hy: string[]; en: string[] })[L.value]

/* the page's own theme / language switches (PX-22 segmented, the same component the kit offers) */
const themeModel = computed({ get: () => prefs.theme, set: (v: string) => (prefs.theme = v === 'dark' ? 'dark' : 'light') })
const langModel = computed({ get: () => L.value, set: (v: string) => setLocale(v as Locale) })

const width = ref(typeof window === 'undefined' ? 1440 : window.innerWidth)
const onResize = () => (width.value = window.innerWidth)
onMounted(() => window.addEventListener('resize', onResize))
onBeforeUnmount(() => window.removeEventListener('resize', onResize))

const sections = computed(() => [
  ['behaviours', L.value === 'en' ? 'Behaviours' : 'Վարքագծեր'],
  ['buttons', x('buttons')],
  ['fields', x('fields')],
  ['autocomplete', x('autocomplete')],
  ['segmented', x('segmented')],
  ['filters', x('filter')],
  ['table', x('table')],
  ['tree', x('tree')],
  ['badges', x('badges')],
  ['orders', x('ordersKit')],
  ['tabs', x('tabs')],
  ['windows', x('windows')],
  ['toasts', x('toasts')],
  ['states', x('states')],
  ['codes', x('codes')],
])

/* the orders' pieces (AS-009) */
const demoFile = ref<File | null>(null)
const demoFile2 = ref<File | null>(null)

/* fields */
const name = ref('')
const oem = ref('04')
const note = ref('')
const unit = ref('')
const unitOptions = computed(() => xs('units').map((u) => ({ value: u, label: u })))
const oemError = computed(() => (oem.value.trim().length < 4 ? x('oemError') : undefined))

/* autocomplete */
const supplier = ref<AcItem | null>(null)
const source = supplierSource()
function onCreate(label: string) {
  supplier.value = { value: `new:${label}`, label }
  toasts.show('success', x('created'), label)
}

/* multi-select, checkbox */
const fits = ref<string[]>(['Toyota/Camry', 'Toyota/RAV4'])
const original = ref(true)
const partly = ref(false)

/* segmented */
const segStock = ref('all')
const segCounts = computed(() => {
  const c = { all: PARTS.length, in: 0, low: 0, none: 0 }
  PARTS.forEach((p) => c[stockLevel(p.qty, p.min)]++)
  return c
})
const segOptions = computed(() => [
  { value: 'all', label: x('segAll'), count: segCounts.value.all },
  { value: 'in', label: x('segIn'), count: segCounts.value.in },
  { value: 'low', label: x('segLow'), count: segCounts.value.low },
  { value: 'none', label: x('segNone'), count: segCounts.value.none },
  { value: 'off', label: x('segDisabled'), disabled: true },
])

/* filter dropdowns */
const fSection = ref<string[]>([])
const fBrand = ref<string[]>(['Bosch', 'Mann', 'TRW'])
const fPeriod = ref<string[]>([])
const sectionOptions = computed(() => Object.entries(SECTION_LABEL).map(([value, l]) => ({ value, label: l[L.value] })))
const brandOptions = computed(() =>
  [...new Set(PARTS.map((p) => p.brand))].sort().map((b) => ({ value: b, label: b, count: PARTS.filter((p) => p.brand === b).length })),
)
const periodOptions = computed(() => xs('periods').map((p, i) => ({ value: String(i), label: p })))

/* table */
const tableState = ref('data')
const tableStates = computed(() => [
  { value: 'data', label: x('stData') },
  { value: 'loading', label: x('stLoading') },
  { value: 'error', label: x('stError') },
  { value: 'empty', label: x('stEmpty') },
])
const columns = computed<Column<Part>[]>(() => [
  { key: 'oem', label: x('colOem'), sortable: true, width: '11rem' },
  { key: 'name', label: x('colName'), sortable: true, value: (r) => r.name[L.value] },
  { key: 'brand', label: x('colBrand'), sortable: true },
  { key: 'cell', label: x('colCell'), sortable: true },
  { key: 'qty', label: x('colQty'), sortable: true, numeric: true },
  { key: 'state', label: x('colState'), searchable: false, value: (r) => r.qty },
  { key: 'price', label: x('colPrice'), sortable: true, numeric: true, searchable: false },
])
const tableFilters = computed<TableFilter<Part>[]>(() => [
  { key: 'section', label: x('section'), options: sectionOptions.value },
  { key: 'brand', label: x('brand'), options: brandOptions.value, multiple: true },
  {
    key: 'stock',
    label: x('colState'),
    options: [
      { value: 'in', label: t('ui.stock.in') },
      { value: 'low', label: t('ui.stock.low') },
      { value: 'none', label: t('ui.stock.none') },
    ],
    multiple: true,
    match: (r, v) => stockLevel(r.qty, r.min) === v,
  },
])
const rowActions = computed<MenuAction[]>(() => [
  { key: 'edit', label: x('edit'), icon: IconEdit },
  { key: 'move', label: x('move'), icon: IconArrowsMove },
  { key: 'delete', label: x('remove'), icon: IconTrash, danger: true },
])
const tableRows = computed(() => (tableState.value === 'empty' ? [] : PARTS))
function onRow(p: Part) {
  toasts.show('info', x('opened'), `${p.name[L.value]} · ${p.oem}`)
}
function onAction(key: string, p: Part) {
  if (key === 'delete') confirmOpen.value = true
  else toasts.show('info', key === 'edit' ? x('edit') : x('move'), `${p.name[L.value]} · ${p.oem}`)
}

/* tree */
const tree = computed(() => warehouseTree(L.value === 'hy'))
const cell = ref<string | null>('A-01-02')
const treeRef = ref<InstanceType<typeof TTree> | null>(null)

/* tabs */
const tab = ref('info')
const tabs = computed(() => [
  { key: 'info', label: x('tabInfo') },
  { key: 'stock', label: x('tabStock'), count: 24 },
  { key: 'history', label: x('tabHistory'), count: 7 },
])

/* windows */
const modalOpen = ref(false)
const modalLgOpen = ref(false)
const sideOpen = ref(false)
const confirmOpen = ref(false)
const confirmBusy = ref(false)
function doDelete() {
  confirmBusy.value = true
  setTimeout(() => {
    confirmBusy.value = false
    confirmOpen.value = false
    toasts.show('success', x('deleted'), '04152-YZZA1')
  }, 900)
}

/* states, pagination */
const retrying = ref(false)
function retry() {
  retrying.value = true
  setTimeout(() => (retrying.value = false), 1000)
}
const page = ref(3)
watch(L, () => (unit.value = ''))
</script>

<template>
  <Head :title="t('kit.title')" />
  <PageHeader :title="t('kit.title')" :crumbs="[{ label: t('nav.home'), to: '/admin' }, { label: t('kit.title') }]">
    <template #actions>
      <TSegmented
        v-model="themeModel"
        :label="t('account.theme')"
        :options="[
          { value: 'light', label: t('account.light'), icon: IconSun },
          { value: 'dark', label: t('account.dark'), icon: IconMoon },
        ]"
      />
      <TSegmented
        v-model="langModel"
        :label="t('account.language')"
        :options="[
          { value: 'hy', label: 'ՀԱՅ' },
          { value: 'en', label: 'ENG' },
        ]"
      />
    </template>
  </PageHeader>

  <div class="page-body">
    <div class="container-xl">
      <div class="row g-3">
        <div class="col-12">
          <p class="text-secondary mb-2">{{ t('kit.intro') }} <TDeviceWidthLabel :width="width" /></p>
          <nav class="d-flex flex-wrap gap-2" :aria-label="t('kit.pretitle')">
            <a v-for="[id, label] in sections" :key="id" :href="`#${id}`" class="btn btn-sm btn-quiet">{{ label }}</a>
          </nav>
        </div>

        <BehaviourDemos />

        <!-- Buttons -->
        <div id="buttons" class="col-12">
          <TCard :title="x('buttons')" :subtitle="x('buttonsNote')">
            <template #actions><RuleIds :ids="['B-BUTTON-1', 'B-BUTTON-6', 'B-ICON-1', 'B-ICON-2', 'B-PRESS-1']" /></template>
            <div class="tb-kit-row mb-3">
              <TButton variant="main" :icon="IconDeviceFloppy">{{ x('save') }}</TButton>
              <TButton>{{ x('cancel') }}</TButton>
              <TButton variant="danger" :icon="IconTrash">{{ x('remove') }}</TButton>
              <TButton variant="main" loading>{{ x('saving') }}</TButton>
              <TButton variant="main" disabled>{{ x('disabled') }}</TButton>
              <TButton disabled>{{ x('disabled') }}</TButton>
            </div>
            <div class="tb-kit-label">{{ x('sizes') }}</div>
            <div class="tb-kit-row mb-3">
              <TButton variant="main" size="sm">{{ x('next') }}</TButton>
              <TButton variant="main">{{ x('next') }}</TButton>
              <TButton variant="main" size="lg">{{ x('next') }}</TButton>
              <TButton size="sm" :icon="IconPlus">{{ x('add') }}</TButton>
            </div>
            <div class="tb-kit-label">{{ x('iconButtons') }}</div>
            <div class="tb-kit-row">
              <TIconButton :icon="IconEdit" :label="x('edit')" />
              <TIconButton :icon="IconInfoCircle" label="Info" />
              <TIconButton :icon="IconX" :label="t('ui.close')" />
              <TIconButton :icon="IconTrash" :label="x('remove')" variant="danger" />
              <TIconButton :icon="IconEdit" :label="x('edit')" size="sm" />
              <TIconButton :icon="IconEdit" :label="x('disabled')" disabled />
            </div>
          </TCard>
        </div>

        <!-- Fields -->
        <div id="fields" class="col-12 col-lg-6">
          <TCard :title="x('fields')">
            <template #actions><RuleIds :ids="['B-FIELD-1', 'B-FIELD-2', 'B-FIELD-3', 'B-FEEDBACK-5']" /></template>
            <TInput v-model="name" :label="x('partName')" :placeholder="x('partNamePh')" required />
            <TInput v-model="oem" :label="x('oem')" :hint="x('oemHint')" :error="oemError" required />
            <TSelect v-model="unit" :label="x('unit')" :placeholder="x('unitPh')" :options="unitOptions" required />
            <TTextarea v-model="note" :label="x('note')" :placeholder="x('notePh')" />
            <TInput model-value="—" :label="x('disabledField')" disabled />
            <div class="tb-kit-label mt-2">{{ x('checkbox') }}</div>
            <TCheckbox v-model="original" :label="x('cbOriginal')" :hint="x('cbOriginalHint')" />
            <TCheckbox v-model="partly" :label="x('cbAll')" indeterminate />
            <TCheckbox :model-value="false" :label="x('disabled')" disabled />
          </TCard>
        </div>

        <!-- Autocomplete + MultiSelect -->
        <div id="autocomplete" class="col-12 col-lg-6">
          <TCard :title="`${x('autocomplete')} · ${x('multiselect')}`">
            <template #actions><RuleIds :ids="['B-AUTO-2', 'B-AUTO-6', 'B-AUTO-9', 'B-AUTO-10', 'B-MULTI-1', 'B-MULTI-3']" /></template>
            <TAutocomplete
              v-model="supplier"
              :source="source"
              :label="x('supplier')"
              :placeholder="x('supplierPh')"
              :hint="x('supplierHint')"
              can-create
              @create="onCreate"
            />
            <TMultiSelect v-model="fits" :groups="MAKE_GROUPS" :label="x('fits')" :placeholder="x('fitsPh')" />
            <TMultiSelect :model-value="[]" :groups="MAKE_GROUPS" :label="x('fits')" :placeholder="x('fitsPh')" />
          </TCard>
        </div>

        <!-- Segmented -->
        <div id="segmented" class="col-12 col-lg-6">
          <TCard :title="x('segmented')" :subtitle="x('segmentedNote')">
            <template #actions><RuleIds :ids="['B-TABS-7', 'B-TABS-8', 'B-PRESS-2']" /></template>
            <TSegmented v-model="segStock" :label="x('colState')" :options="segOptions" />
            <div class="mt-3">
              <TSegmented v-model="tableState" :label="x('table')" :options="tableStates" />
            </div>
          </TCard>
        </div>

        <!-- Filter dropdowns -->
        <div id="filters" class="col-12 col-lg-6">
          <TCard :title="x('filter')" :subtitle="x('filterNote')">
            <template #actions><RuleIds :ids="['B-FILTER-4', 'B-FILTER-5', 'B-FILTER-11', 'B-FILTER-13']" /></template>
            <div class="tb-kit-row">
              <TFilterDropdown v-model="fSection" :name="x('section')" :options="sectionOptions" />
              <TFilterDropdown v-model="fBrand" :name="x('brand')" :options="brandOptions" multiple />
              <TFilterDropdown v-model="fPeriod" :name="x('period')" :options="periodOptions" />
            </div>
          </TCard>
        </div>

        <!-- Data table -->
        <div id="table" class="col-12">
          <h3 class="mb-2">{{ x('table') }} <RuleIds :ids="['B-TABLE-3', 'B-TABLE-5', 'B-ROW-1', 'B-ROW-2', 'B-ROW-4', 'B-STATE-2', 'B-STATE-3', 'B-SEARCH-4']" /></h3>
          <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <span class="text-secondary">{{ x('tableNote') }}</span>
            <TSegmented v-model="tableState" :label="x('table')" :options="tableStates" size="sm" />
          </div>
          <TDataTable
            :columns="columns"
            :rows="tableRows"
            row-key="id"
            :label="x('table')"
            :filters="tableFilters"
            :page-size="8"
            :loading="tableState === 'loading'"
            :error="tableState === 'error'"
            :actions="rowActions"
            :empty-title="x('emptyParts')"
            :empty-text="x('emptyPartsText')"
            clickable
            @row-click="onRow"
            @action="onAction"
            @retry="tableState = 'data'"
          >
            <template #toolbar-end>
              <TButton variant="main" :icon="IconPlus">{{ x('addPart') }}</TButton>
            </template>
            <template #empty-action>
              <TButton variant="main" :icon="IconPlus">{{ x('addPart') }}</TButton>
            </template>
            <template #cell-oem="{ row }"><TCodeText :code="row.oem" /></template>
            <template #cell-cell="{ row }"><TCodeText :code="row.cell" /></template>
            <template #cell-state="{ row }"><TStockState :qty="row.qty" :min="row.min" /></template>
            <template #cell-price="{ row }"><TMoney :amount="row.price" /></template>
          </TDataTable>
        </div>

        <!-- Tree -->
        <div id="tree" class="col-12 col-lg-6">
          <TCard :title="x('tree')" :subtitle="x('treeNote')">
            <template #actions>
              <div class="btn-list align-items-center">
                <RuleIds :ids="['B-TREE-2', 'B-TREE-5', 'B-TREE-10', 'B-TREE-11', 'B-PLACES-5']" />
                <TButton size="sm" @click="treeRef?.expandAll(true)">{{ x('expandAll') }}</TButton>
                <TButton size="sm" @click="treeRef?.expandAll(false)">{{ x('collapseAll') }}</TButton>
              </div>
            </template>
            <TTree ref="treeRef" v-model="cell" :nodes="tree" :label="x('tree')" :default-expanded="['1', '1-1']" storage-key="ui-demo" />
            <p class="mt-3 mb-0 text-secondary">{{ x('chosenCell') }}: <TCodeText v-if="cell" :code="cell" /></p>
          </TCard>
        </div>

        <!-- Badges + stock state + card -->
        <div id="badges" class="col-12 col-lg-6">
          <TCard :title="x('badges')">
            <template #actions><RuleIds :ids="['B-BADGE-1', 'B-BADGE-2', 'B-PARTS-9']" /></template>
            <div class="tb-kit-row mb-3">
              <TBadge>gray</TBadge>
              <TBadge tone="blue">blue</TBadge>
              <TBadge tone="azure">azure</TBadge>
              <TBadge tone="cyan">cyan</TBadge>
              <TBadge tone="green">green</TBadge>
              <TBadge tone="yellow">yellow</TBadge>
              <TBadge tone="orange">orange</TBadge>
              <TBadge tone="red">red</TBadge>
              <TBadge tone="purple" dot>purple</TBadge>
            </div>
            <div class="tb-kit-row mb-3">
              <TStockState :qty="24" :min="10" />
              <TStockState :qty="3" :min="4" />
              <TStockState :qty="0" :min="4" />
              <TStockState :qty="24" :min="10" show-qty :unit="xs('units')[0]" />
              <TStockState :qty="3" :min="4" show-qty :unit="xs('units')[1]" />
            </div>
            <div class="tb-kit-label">{{ x('cards') }}</div>
            <TCard :title="x('cardTitle')" :subtitle="x('cardSub')">
              <template #actions><TStockState :qty="24" :min="10" show-qty /></template>
              <div class="d-flex justify-content-between"><TCodeText code="A-01-02" /><TMoney :amount="4500" /></div>
              <template #footer>
                <div class="btn-list justify-content-end">
                  <TButton size="sm" :icon="IconArrowsMove">{{ x('move') }}</TButton>
                  <TButton size="sm" variant="danger">{{ x('writeOff') }}</TButton>
                </div>
              </template>
            </TCard>
          </TCard>
        </div>

        <!-- AS-009: the orders' kit growth -->
        <div id="orders" class="col-12">
          <TCard :title="x('ordersKit')" :subtitle="x('ordersKitNote')">
            <template #actions><RuleIds :ids="['B-ORDER-1', 'B-ORDER-3', 'B-ORDER-6', 'B-FILE-1', 'B-HOVER-4', 'B-REMAIN-1', 'B-FILTER-35', 'B-AUTO-13']" /></template>
            <div class="tb-kit-label">TSteps</div>
            <TSteps class="mb-3" :label="x('ordersKit')" :steps="xs('stepsDemo').map((s, i) => ({ key: String(i), label: s, who: i < 4 ? x('stepsWho') : null, when: i < 4 ? `0${i + 1}.12.2026 10:0${i}` : null, current: i === 3 }))" />
            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6"><div class="tb-kit-label">TFileDrop</div><TFileDrop v-model="demoFile" :text="x('fileText')" /></div>
              <div class="col-12 col-md-6"><div class="tb-kit-label">TFileDrop · block</div><TFileDrop v-model="demoFile2" block :text="x('fileBlock')" /></div>
            </div>
            <div class="tb-kit-row">
              <TTooltip :text="x('tipText')" focusable><TButton variant="danger" disabled>{{ x('cancelOrder') }}</TButton></TTooltip>
              <TButton variant="attention">{{ x('remaining') }}<span class="badge bg-orange text-orange-fg tb-count-badge">5</span></TButton>
              <TBadge>{{ t('orders.status.draft') }}</TBadge>
              <TBadge tone="yellow">{{ t('orders.status.waiting') }}</TBadge>
              <TBadge tone="blue">{{ t('orders.status.active') }}</TBadge>
              <TBadge tone="purple">{{ t('orders.status.pickup') }}</TBadge>
              <TBadge tone="cyan">{{ t('orders.status.at_customs') }}</TBadge>
              <TBadge tone="green">{{ t('orders.status.received') }}</TBadge>
              <TBadge tone="red">{{ t('orders.status.cancelled') }}</TBadge>
            </div>
          </TCard>
        </div>

        <!-- Tabs -->
        <div id="tabs" class="col-12 col-lg-6">
          <TCard :title="x('tabs')">
            <template #actions><RuleIds :ids="['B-TABS-2', 'B-TABS-6']" /></template>
            <TTabs v-model="tab" :tabs="tabs" :label="x('tabs')">
              <p class="m-0 text-secondary">{{ x('tabText') }}: <strong class="text-body">{{ tabs.find((tb) => tb.key === tab)?.label }}</strong></p>
            </TTabs>
          </TCard>
        </div>

        <!-- Windows -->
        <div id="windows" class="col-12 col-lg-6">
          <TCard :title="x('windows')">
            <template #actions><RuleIds :ids="['B-MODAL-1', 'B-MODAL-12', 'B-DRAWER-8', 'B-CONFIRM-2', 'B-CONFIRM-5']" /></template>
            <div class="tb-kit-row">
              <TButton @click="modalOpen = true">{{ x('openModal') }}</TButton>
              <TButton @click="modalLgOpen = true">{{ x('openModalLg') }}</TButton>
              <TButton @click="sideOpen = true">{{ x('openSide') }}</TButton>
              <TButton variant="danger" :icon="IconTrash" @click="confirmOpen = true">{{ x('openConfirm') }}</TButton>
            </div>
          </TCard>
        </div>

        <!-- Toasts -->
        <div id="toasts" class="col-12 col-lg-6">
          <TCard :title="x('toasts')">
            <template #actions><RuleIds :ids="['B-TOAST-1', 'B-TOAST-4', 'B-TOAST-8']" /></template>
            <div class="tb-kit-row">
              <TButton @click="toasts.show('success', x('toastOk'))">success</TButton>
              <TButton @click="toasts.show('info', x('toastInfo'))">info</TButton>
              <TButton @click="toasts.show('warning', x('toastWarn'))">warning</TButton>
              <TButton @click="toasts.show('danger', x('toastErr'), x('toastErrText'))">danger</TButton>
            </div>
          </TCard>
        </div>

        <!-- States -->
        <div id="states" class="col-12">
          <h3 class="mb-2">{{ x('states') }} <RuleIds :ids="['B-STATE-1', 'B-STATE-4', 'B-STATE-10']" /></h3>
          <div class="row g-3">
            <div class="col-12 col-md-4">
              <TCard>
                <TEmptyState :title="x('emptyParts')" :text="x('emptyPartsText')">
                  <TButton variant="main" :icon="IconPlus">{{ x('addPart') }}</TButton>
                </TEmptyState>
              </TCard>
            </div>
            <div class="col-12 col-md-4">
              <TCard><TErrorState :retrying="retrying" @retry="retry" /></TCard>
            </div>
            <div class="col-12 col-md-4">
              <TCard><TSkeleton variant="card" :lines="4" :delay="0" /></TCard>
            </div>
            <div class="col-12">
              <TCard :title="x('pagination')">
            <template #actions><RuleIds :ids="['B-PAG-2', 'B-PAG-5']" /></template>
                <TPagination v-model:page="page" :pages="12" :total="231" :from="(page - 1) * 20 + 1" :to="Math.min(page * 20, 231)" />
              </TCard>
            </div>
          </div>
        </div>

        <!-- Codes, money, width -->
        <div id="codes" class="col-12">
          <TCard :title="x('codes')">
            <template #actions><RuleIds :ids="['B-NUMBER-2', 'B-FIELD-5', 'B-BASE-1']" /></template>
            <div class="tb-kit-row mb-3">
              <TCodeText code="04152-YZZA1" copyable />
              <TCodeText code="0 986 494 524" />
              <TCodeText code="A-01-02" />
            </div>
            <div class="tb-kit-row mb-3">
              <TMoney :amount="4500" />
              <TMoney :amount="1250000" />
              <TMoney :amount="-18500" />
              <TMoney :amount="99.5" :decimals="2" />
            </div>
            <div class="tb-kit-row">
              <TDeviceWidthLabel :width="1440" />
              <TDeviceWidthLabel :width="768" />
              <TDeviceWidthLabel :width="390" />
              <span class="text-secondary">· {{ x('current') }}:</span>
              <TDeviceWidthLabel :width="width" />
            </div>
          </TCard>
        </div>
      </div>
    </div>
  </div>

  <TModal v-model:open="modalOpen" :title="x('modalTitle')" size="sm" status="success">
    <p class="m-0">{{ x('modalText') }}</p>
    <template #footer="{ close }">
      <TButton variant="main" block @click="close">{{ x('ok') }}</TButton>
    </template>
  </TModal>

  <TModal v-model:open="modalLgOpen" :title="x('addPart')" size="lg">
    <div class="row">
      <div class="col-md-6"><TInput v-model="name" :label="x('partName')" :placeholder="x('partNamePh')" required /></div>
      <div class="col-md-6"><TInput v-model="oem" :label="x('oem')" :error="oemError" required /></div>
      <div class="col-12"><TMultiSelect v-model="fits" :groups="MAKE_GROUPS" :label="x('fits')" :placeholder="x('fitsPh')" /></div>
      <div class="col-12"><TTextarea v-model="note" :label="x('note')" :placeholder="x('notePh')" /></div>
    </div>
    <template #footer="{ close }">
      <TButton @click="close">{{ x('cancel') }}</TButton>
      <TButton variant="main" :icon="IconDeviceFloppy" @click="close">{{ x('save') }}</TButton>
    </template>
  </TModal>

  <TSidePanel v-model:open="sideOpen" :title="x('cardTitle')">
    <p class="text-secondary">{{ x('cardSub') }}</p>
    <TTabs v-model="tab" :tabs="tabs" :label="x('tabs')">
      <div class="d-flex flex-column gap-2">
        <div><TCodeText code="04152-YZZA1" copyable /></div>
        <div><TStockState :qty="24" :min="10" show-qty /></div>
        <div><TMoney :amount="4500" /></div>
      </div>
    </TTabs>
    <template #footer="{ close }">
      <TButton @click="close">{{ t('ui.close') }}</TButton>
      <TButton variant="main" @click="close">{{ x('save') }}</TButton>
    </template>
  </TSidePanel>

  <TConfirmDialog v-model:open="confirmOpen" :title="x('confirmTitle')" :text="x('confirmText')" :confirm-label="x('remove')" :loading="confirmBusy" @confirm="doDelete" />
</template>
