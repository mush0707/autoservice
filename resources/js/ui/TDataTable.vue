<script setup lang="ts" generic="R extends Record<string, unknown>">
/**
 * A list on Tabler's card table: a search, filter chips (PX-20), sort by header, pages, and the states
 * loading (skeleton) / error (retry) / empty / empty under a filter. G-UX-14: with no rows and nothing filtered,
 * no toolbar — only the empty state and its action. A row press opens it (`row-click`); its menu sits apart (G-UX-08).
 */
import { computed, ref, watch } from 'vue'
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
  }>(),
  { filters: () => [], searchable: true, pageSize: 20, initialSort: null },
)
const emit = defineEmits<{ 'row-click': [row: R]; action: [key: string, row: R]; retry: [] }>()
const { t } = useI18n()

const query = ref('')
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

function press(key: string) {
  sort.value = nextSort(sort.value, key)
}
function ariaSort(key: string) {
  if (sort.value?.key !== key) return 'none'
  return sort.value.dir === 'asc' ? 'ascending' : 'descending'
}
function clearAll() {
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
    emit('row-click', row)
  }
}
const alignCls = (c: Column<R>) => (c.numeric || c.align === 'end' ? 'text-end' : c.align === 'center' ? 'text-center' : '')
defineExpose({ query, values, sort, page, view })
</script>

<template>
  <div class="card tb-table">
    <div v-if="showToolbar" class="card-body border-bottom py-3">
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <div v-if="searchable" class="input-icon flex-fill" style="min-width: 12rem; max-width: 22rem">
          <span class="input-icon-addon"><IconSearch :size="18" stroke-width="1.75" /></span>
          <input v-model="query" type="search" class="form-control" :placeholder="t('ui.search')" :aria-label="t('ui.search')" />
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

    <div v-if="loading" class="card-body"><TSkeleton variant="table" :lines="5" :cols="Math.min(columns.length, 5)" /></div>
    <TErrorState v-else-if="error" @retry="emit('retry')" />
    <TEmptyState v-else-if="!rows.length" :title="emptyTitle ?? t('ui.empty')" :text="emptyText">
      <slot name="empty-action" />
    </TEmptyState>
    <TEmptyState v-else-if="!filtered.length" :title="t('ui.emptyFiltered')">
      <TButton @click="clearAll">{{ t('ui.clearFilters') }}</TButton>
    </TEmptyState>
    <div v-else class="table-responsive">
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
        <tbody>
          <tr
            v-for="row in view.rows"
            :key="String(row[rowKey])"
            :class="{ 'is-clickable': clickable }"
            :tabindex="clickable ? 0 : undefined"
            @click="clickable && emit('row-click', row)"
            @keydown="onRowKey($event, row)"
          >
            <td v-for="c in columns" :key="c.key" :class="[alignCls(c), { 'tb-num': c.numeric }]">
              <slot :name="`cell-${c.key}`" :row="row" :value="cellValue(row, c)">{{ cellValue(row, c) }}</slot>
            </td>
            <td v-if="hasActions" class="text-end">
              <TMenu :actions="rowActions(row)" @select="emit('action', $event, row)" />
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="!loading && !error && filtered.length" class="card-footer">
      <TPagination v-model:page="page" :pages="view.pages" :total="view.total" :from="view.from" :to="view.to" />
    </div>
  </div>
</template>
