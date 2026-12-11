<script setup lang="ts" generic="R extends Record<string, unknown>">
/**
 * A list on Tabler's card table: a search, filter chips (PX-20), sort by header, pages, and the states
 * loading (skeleton) / error (retry) / empty / empty under a filter. G-UX-14: with no rows and nothing filtered,
 * no toolbar — only the empty state and its action (B-STATE-2). A row press tints the row and opens it after 150 ms
 * (`row-click`, G-UX-13, B-ROW-2); its menu sits apart (G-UX-08, B-ROW-4). Motion (B-ROW-7…9, B-TABLE-11): the
 * content fades in after the skeleton; a row the person created fades in and one removed fades out, but a search,
 * a filter, a sort or a page change replaces the rows at once; `flash` (row keys) lights the rows the person just
 * changed for 2 s (B-FEEDBACK-1, -2). The search is debounced 300 ms (B-SEARCH-4).
 */
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconArrowDown, IconArrowUp, IconSearch, IconSelector } from '@tabler/icons-vue'
import {
  filterRows,
  isFiltered,
  nextSort,
  paginate,
  searchRows,
  sortRows,
  cellValue,
  type Column,
  type FilterValues,
  type SortState,
  type TableFilter,
} from './logic/table'
import TFilterDropdown from './TFilterDropdown.vue'
import TMenu, { type MenuAction } from './TMenu.vue'
import TPagination from './TPagination.vue'
import TSkeleton from './TSkeleton.vue'
import TEmptyState from './TEmptyState.vue'
import TErrorState from './TErrorState.vue'
import TButton from './TButton.vue'
import { vPress } from './press'
import { afterPress } from './motion'
import { useFlash } from './useFlash'

const props = withDefaults(
  defineProps<{
    columns: Column<R>[]
    rows: R[]
    rowKey: keyof R & string
    label: string
    filters?: TableFilter<R>[]
    searchable?: boolean
    pageSize?: number
    loading?: boolean
    error?: boolean
    clickable?: boolean
    actions?: MenuAction[] | ((row: R) => MenuAction[])
    emptyTitle?: string
    emptyText?: string
    initialSort?: SortState | null
    /** Keys of rows the person just changed: they light up for 2 s (B-FEEDBACK-1). */
    flash?: (string | number)[]
  }>(),
  { filters: () => [], searchable: true, pageSize: 20, initialSort: null },
)
const emit = defineEmits<{ 'row-click': [row: R]; action: [key: string, row: R]; retry: [] }>()
const { t } = useI18n()

const query = ref('')
/** The search field's own text; `query` follows it 300 ms after the last key (B-SEARCH-4), at once on Enter. */
const typed = ref('')
let searchTimer: ReturnType<typeof setTimeout> | null = null
watch(typed, (v) => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => (query.value = v), 300)
})
function searchNow() {
  if (searchTimer) clearTimeout(searchTimer)
  query.value = typed.value
}
onBeforeUnmount(() => searchTimer && clearTimeout(searchTimer))
const values = ref<FilterValues>({})
const sort = ref<SortState | null>(props.initialSort)
const page = ref(1)

const filtered = computed(() => searchRows(filterRows(props.rows, props.filters, values.value), props.columns, query.value))
const sorted = computed(() => sortRows(filtered.value, props.columns, sort.value))
const view = computed(() => paginate(sorted.value, page.value, props.pageSize))
const active = computed(() => isFiltered(values.value, query.value))
/** G-UX-14: the toolbar exists once there is a row, and stays while a filter or a search is on. */
const showToolbar = computed(() => (props.rows.length > 0 || active.value) && (props.searchable || props.filters.length > 0))
const hasActions = computed(() => !!props.actions)

watch([query, values], () => (page.value = 1), { deep: true })

/* B-ROW-7…9: rows come and go with a fade only when the rows themselves changed (a create, a delete);
 * a search / filter / sort / page change swaps them at once. */
const quiet = ref(false)
watch(
  [query, values, sort, page],
  () => {
    quiet.value = true
    void nextTick(() => nextTick(() => (quiet.value = false)))
  },
  { deep: true, flush: 'sync' },
)
const rowTransition = computed(() => (quiet.value ? 'tb-none' : 'tb-row'))

const flasher = useFlash()
watch(
  () => props.flash,
  (keys) => keys?.length && flasher.flash(keys),
  { immediate: true },
)

let cancelPress: (() => void) | null = null
function open(row: R) {
  cancelPress?.()
  cancelPress = afterPress(() => emit('row-click', row))
}
onBeforeUnmount(() => cancelPress?.())

function press(key: string) {
  sort.value = nextSort(sort.value, key)
}
function ariaSort(key: string) {
  if (sort.value?.key !== key) return 'none'
  return sort.value.dir === 'asc' ? 'ascending' : 'descending'
}
function clearAll() {
  typed.value = ''
  query.value = ''
  values.value = {}
}
function rowActions(row: R): MenuAction[] {
  return typeof props.actions === 'function' ? props.actions(row) : (props.actions ?? [])
}
function setFilter(key: string, v: string[]) {
  values.value = { ...values.value, [key]: v }
}
function onRowKey(e: KeyboardEvent, row: R) {
  if (!props.clickable || e.target !== e.currentTarget) return
  if (e.key === 'Enter' || e.key === ' ') {
    e.preventDefault()
    open(row)
  }
}
const alignCls = (c: Column<R>) => (c.numeric || c.align === 'end' ? 'text-end' : c.align === 'center' ? 'text-center' : '')
defineExpose({ query, typed, values, sort, page, view, flash: flasher.flash })
</script>

<template>
  <div class="card tb-table">
    <div v-if="showToolbar" class="card-body border-bottom py-3">
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <div v-if="searchable" class="input-icon flex-fill" style="min-width: 12rem; max-width: 22rem">
          <span class="input-icon-addon"><IconSearch :size="18" stroke-width="1.75" /></span>
          <input v-model="typed" type="search" class="form-control" :placeholder="t('ui.search')" :aria-label="t('ui.search')" @keydown.enter.prevent="searchNow" />
        </div>
        <TFilterDropdown
          v-for="f in filters"
          :key="f.key"
          :name="f.label"
          :options="f.options"
          :multiple="f.multiple"
          :model-value="values[f.key] ?? []"
          @update:model-value="setFilter(f.key, $event)"
        />
        <div class="ms-auto d-flex gap-2"><slot name="toolbar-end" /></div>
      </div>
    </div>

    <Transition name="tb-swap" mode="out-in">
      <div v-if="loading" key="loading" class="card-body"><TSkeleton variant="table" :lines="5" :cols="Math.min(columns.length, 5)" /></div>
      <TErrorState v-else-if="error" key="error" @retry="emit('retry')" />
      <TEmptyState v-else-if="!rows.length" key="empty" :title="emptyTitle ?? t('ui.empty')" :text="emptyText">
        <slot name="empty-action" />
      </TEmptyState>
      <TEmptyState v-else-if="!filtered.length" key="empty-filtered" :title="t('ui.emptyFiltered')">
        <TButton @click="clearAll">{{ t('ui.clearFilters') }}</TButton>
      </TEmptyState>
      <div v-else key="rows" class="table-responsive">
        <table class="table card-table table-vcenter" :aria-label="label">
          <thead>
            <tr>
              <th v-for="c in columns" :key="c.key" :class="alignCls(c)" :style="c.width ? { width: c.width } : undefined" :aria-sort="c.sortable ? ariaSort(c.key) : undefined">
                <button v-if="c.sortable" type="button" class="tb-sort" :data-sort="c.key" @click="press(c.key)">
                  {{ c.label }}
                  <IconArrowUp v-if="sort?.key === c.key && sort.dir === 'asc'" :size="14" />
                  <IconArrowDown v-else-if="sort?.key === c.key && sort.dir === 'desc'" :size="14" />
                  <IconSelector v-else :size="14" class="opacity-50" />
                </button>
                <template v-else>{{ c.label }}</template>
              </th>
              <th v-if="hasActions" class="w-1"><span class="visually-hidden">{{ t('ui.actions') }}</span></th>
            </tr>
          </thead>
          <TransitionGroup :name="rowTransition" tag="tbody">
            <tr
              v-for="row in view.rows"
              :key="String(row[rowKey])"
              v-press.tint="!!clickable"
              :class="[{ 'is-clickable': clickable }, flasher.cls(String(row[rowKey]))]"
              :tabindex="clickable ? 0 : undefined"
              @click="clickable && open(row)"
              @keydown="onRowKey($event, row)"
            >
              <td v-for="c in columns" :key="c.key" :class="[alignCls(c), { 'tb-num': c.numeric }]">
                <slot :name="`cell-${c.key}`" :row="row" :value="cellValue(row, c)">{{ cellValue(row, c) }}</slot>
              </td>
              <td v-if="hasActions" class="text-end">
                <TMenu :actions="rowActions(row)" @select="emit('action', $event, row)" />
              </td>
            </tr>
          </TransitionGroup>
        </table>
      </div>
    </Transition>

    <div v-if="!loading && !error && filtered.length" class="card-footer">
      <TPagination v-model:page="page" :pages="view.pages" :total="view.total" :from="view.from" :to="view.to" />
    </div>
  </div>
</template>
