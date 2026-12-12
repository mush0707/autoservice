<script setup lang="ts" generic="R extends Record<string, unknown>">
/**
 * A list on Tabler's card table: a search, filter chips (PX-20), sort by header, pages, and the states
 * loading (skeleton) / error (retry) / empty / empty under a filter. G-UX-14: with no rows and nothing filtered,
 * no toolbar — only the empty state and its action (B-STATE-2). A row press tints the row and opens it after 150 ms
 * (`row-click`, G-UX-13, B-ROW-2); its menu sits apart (G-UX-08, B-ROW-4). Motion (B-ROW-7…9, B-TABLE-11): the
 * content fades in after its first skeleton; a refresh (`loading` with rows) keeps the rows and shows a local sign
 * (B-TABLE-9, B-STATE-6). Only the rows the page names in `motionKeys` (the ones the person just created or removed)
 * fade in / out; any other change of the rows — a search, a filter, a sort, a page, a server answer — swaps them at
 * once (B-ROW-7…9). `flash` (row keys) lights the rows the person just changed for 2 s (B-FEEDBACK-1, -2). The search is
 * debounced 300 ms (B-SEARCH-4).
 * `serverPaged`: the server pages, searches and filters (a page's `useListQuery`); the table shows the rows it is given
 * and the page's own `footer` (AS-003). `stacked`: the rows as a list (a phone's list, B-TABLE-7, B-PARTS-6) drawn by the
 * `item` slot, with the same press, highlight and motion. `rowClass` adds a row's own class (an archived row's tone).
 * `header`: the card's own head over the table — a title and its count (AS-022's service book).
 */
import { computed, onBeforeUnmount, ref, watch } from 'vue'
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
import { SEARCH_DEBOUNCE, afterPress, fade, holdChosen } from './motion'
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
    /** Keys of rows the person just created or removed: only they fade in / out (B-ROW-7, -8). */
    motionKeys?: (string | number)[]
    /** The server pages, searches and filters: no own toolbar or pages; the page's `footer` slot instead. */
    serverPaged?: boolean
    /** The rows as a list (`item` slot) instead of a table. */
    stacked?: boolean
    rowClass?: (row: R) => string | undefined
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
  searchTimer = setTimeout(() => (query.value = v), SEARCH_DEBOUNCE)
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
const view = computed(() => paginate(sorted.value, page.value, props.serverPaged ? Math.max(1, sorted.value.length) : props.pageSize))
const active = computed(() => isFiltered(values.value, query.value))
/** G-UX-14: the toolbar exists once there is a row, and stays while a filter or a search is on. */
const showToolbar = computed(() => !props.serverPaged && (props.rows.length > 0 || active.value) && (props.searchable || props.filters.length > 0))
const hasActions = computed(() => !!props.actions)

watch([query, values], () => (page.value = 1), { deep: true })

/* B-ROW-7…9: a row fades only when the page names it (a create, a delete); everything else is swapped at once. */
const moving = (el: Element) => (props.motionKeys ?? []).map(String).includes((el as HTMLElement).dataset.key ?? '')
function onEnter(el: Element, done: () => void) {
  if (moving(el)) fade(el, 'in', done)
  else done()
}
function onLeave(el: Element, done: () => void) {
  if (moving(el)) fade(el, 'out', done)
  else done()
}

const flasher = useFlash()
watch(
  () => props.flash,
  (keys) => keys?.length && flasher.flash(keys),
  { immediate: true },
)

let cancelPress: (() => void) | null = null
function open(row: R, el?: EventTarget | null) {
  cancelPress?.()
  holdChosen(el as Element | null)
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
    open(row, e.currentTarget)
  }
}
const alignCls = (c: Column<R>) => (c.numeric || c.align === 'end' ? 'text-end' : c.align === 'center' ? 'text-center' : '')
defineExpose({ query, typed, values, sort, page, view, flash: flasher.flash })
</script>

<template>
  <div class="card tb-table">
    <!-- a titled table card (AS-022): its heading and count in the card's own head, never a card in a card (B-CARD-5) -->
    <div v-if="$slots.header" class="card-header d-flex flex-wrap gap-2 align-items-center"><slot name="header" /></div>
    <div v-if="showToolbar" class="card-body border-bottom py-3">
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <div v-if="searchable" class="input-icon flex-fill" style="min-width: 12rem; max-width: 22rem">
          <span class="input-icon-addon"><IconSearch :size="18" stroke-width="1.75" /></span>
          <input v-model="typed" type="search" class="form-control" :placeholder="t('ui.search')" :aria-label="t('ui.search')" @keydown.enter.prevent="searchNow" @keydown.esc.prevent />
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
      <div v-if="loading && !rows.length" key="loading" class="card-body"><TSkeleton variant="table" :lines="5" :cols="Math.min(columns.length, 5)" /></div>
      <TErrorState v-else-if="error && !rows.length" key="error" @retry="emit('retry')" />
      <TEmptyState v-else-if="!rows.length" key="empty" :title="emptyTitle ?? t('ui.empty')" :text="emptyText">
        <slot name="empty-action" />
      </TEmptyState>
      <TEmptyState v-else-if="!filtered.length" key="empty-filtered" :title="t('ui.emptyFiltered')">
        <TButton @click="clearAll">{{ t('ui.clearFilters') }}</TButton>
      </TEmptyState>
      <TransitionGroup
        v-else-if="stacked"
        key="list"
        tag="div"
        class="list-group list-group-flush"
        role="list"
        :aria-label="label"
        :css="false"
        @enter="onEnter"
        @leave="onLeave"
      >
        <div
          v-for="row in view.rows"
          :key="String(row[rowKey])"
          v-press.tint="!!clickable"
          role="listitem"
          :data-key="String(row[rowKey])"
          class="list-group-item"
          :class="[{ 'list-group-item-action is-clickable': clickable }, flasher.cls(String(row[rowKey])), rowClass?.(row)]"
          :tabindex="clickable ? 0 : undefined"
          @click="clickable && open(row, $event.currentTarget)"
          @keydown="onRowKey($event, row)"
        >
          <!-- B-ROWACT-3: a phone row has one «⋯» -->
          <div v-if="hasActions" class="d-flex gap-2 align-items-start">
            <div class="flex-fill min-w-0"><slot name="item" :row="row" /></div>
            <TMenu :actions="rowActions(row)" @select="emit('action', $event, row)" />
          </div>
          <slot v-else name="item" :row="row" />
        </div>
      </TransitionGroup>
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
          <TransitionGroup tag="tbody" :css="false" @enter="onEnter" @leave="onLeave">
            <tr
              v-for="row in view.rows"
              :key="String(row[rowKey])"
              v-press.tint="!!clickable"
              :data-key="String(row[rowKey])"
              :class="[{ 'is-clickable': clickable }, flasher.cls(String(row[rowKey])), rowClass?.(row)]"
              :tabindex="clickable ? 0 : undefined"
              @click="clickable && open(row, $event.currentTarget)"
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

    <div v-if="rows.length && (loading || error)" class="tb-table-note" :role="error ? 'alert' : 'status'">
      <template v-if="error">
        {{ t('ui.loadError') }}
        <TButton size="sm" @click="emit('retry')">{{ t('ui.retry') }}</TButton>
      </template>
      <template v-else><span class="spinner-border spinner-border-sm" aria-hidden="true" /> {{ t('ui.loading') }}</template>
    </div>
    <div v-if="serverPaged && $slots.footer && rows.length" class="card-footer"><slot name="footer" /></div>
    <div v-else-if="!serverPaged && !(loading && !rows.length) && !(error && !rows.length) && filtered.length" class="card-footer">
      <TPagination v-model:page="page" :pages="view.pages" :total="view.total" :from="view.from" :to="view.to" />
    </div>
  </div>
</template>
