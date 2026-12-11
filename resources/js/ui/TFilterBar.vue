<script setup lang="ts">
/**
 * The filter pattern of every list (B-FILTER-*, B-TOOLBAR-*, B-SEARCH-*), one component.
 *
 * Web (≥ 600 px): the search, up to three filters inline (two on a tablet — B-FILTER-1, -3), the rest under
 * «Այլ ֆիլտրեր»; each filter shows its chosen value in place of its name (PX-20, B-FILTER-4); a single choice commits
 * and closes, a multiple one commits each toggle (B-FILTER-11). Under the bar one removable chip per chosen value
 * (bordered ✕, 44 px on touch — B-FILTER-6, -7), six shown then «Ցույց տալ ևս N» (B-FILTER-8), and «Մաքրել ֆիլտրերը»
 * at the end while any filter is on (B-FILTER-9; it keeps the search).
 * Phone (< 600 px): the search full width, a «Ֆիլտրեր» button that opens a full-height sheet (B-FILTER-17…28): the
 * sheet edits a draft — the list and the URL change only on «Կիրառել · N», N counted 250 ms after the last change
 * (`count`); ✕ / Escape discard the draft; no outside-press close; the chips stand above the list.
 * The values go to the URL through `useListQuery` (the page binds `v-model:values` / `v-model:search` to it).
 * The search is debounced 300 ms, Enter at once (B-SEARCH-4); its ✕ is bordered and keeps the focus (B-SEARCH-5).
 * G-UX-14: the page draws this bar only when the list has a row or a filter / search is on (B-STATE-2, -3).
 */
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconAdjustmentsHorizontal, IconCheck, IconChevronDown, IconSearch, IconX } from '@tabler/icons-vue'
import TFilterDropdown from './TFilterDropdown.vue'
import TBadge from './TBadge.vue'
import TButton from './TButton.vue'
import { vPress } from './press'
import { useOutside } from './useOutside'
import { useLayer } from './useLayer'
import { PHONE, TABLET, useMedia } from './useMedia'
import { COUNT_DEBOUNCE, MOTION, SEARCH_DEBOUNCE, motionMs } from './motion'
import {
  activeCount,
  anyActive,
  chipsOf,
  clearValues,
  isActive,
  latestOnly,
  normalizeValues,
  removeChip,
  valuesOf,
  type Chip,
  type FilterDef,
  type FilterValues,
} from './logic/query'
import { toggleValue } from './logic/filter'

const props = withDefaults(
  defineProps<{
    filters: FilterDef[]
    label: string
    searchable?: boolean
    searchPlaceholder?: string
    /** Filters inline on a desktop (a tablet takes at most two). */
    inline?: number
    /** The number of rows a draft would show (the phone sheet's «Կիրառել · N»); may be async. */
    count?: (draft: FilterValues) => number | Promise<number>
  }>(),
  { searchable: true, inline: 3 },
)
const values = defineModel<FilterValues>('values', { default: () => ({}) })
const search = defineModel<string>('search', { default: '' })
const { t } = useI18n()
const uid = useId()

const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const MAX_CHIPS = 6

const maxInline = computed(() => (tablet.value ? Math.min(2, props.inline) : props.inline))
const inlineDefs = computed(() => props.filters.slice(0, maxInline.value))
const moreDefs = computed(() => props.filters.slice(maxInline.value))
const chips = computed(() => chipsOf(props.filters, values.value))
const showAllChips = ref(false)
const shownChips = computed(() => (showAllChips.value ? chips.value : chips.value.slice(0, MAX_CHIPS)))
const filtered = computed(() => anyActive(props.filters, values.value))

function commit(v: FilterValues) {
  values.value = normalizeValues(props.filters, v)
}
function setOne(key: string, v: string[]) {
  commit({ ...values.value, [key]: v })
}

/* ── the search: debounced 300 ms, Enter at once; the URL's value wins when it changes from outside (Back) ── */
const typed = ref(search.value)
let searchTimer: ReturnType<typeof setTimeout> | null = null
/** The last value this bar sent: only a change from outside (Back, «Մաքրել» elsewhere) rewrites the field. */
let sent = search.value
watch(search, (v) => {
  if (v === sent) return
  sent = v
  typed.value = v
})
function send() {
  if (searchTimer) clearTimeout(searchTimer)
  sent = typed.value.trim()
  search.value = sent
}
function onType() {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(send, SEARCH_DEBOUNCE)
}
function searchNow() {
  send()
}
const searchInput = ref<HTMLInputElement | null>(null)
function clearSearch() {
  typed.value = ''
  searchNow()
  searchInput.value?.focus()
}

/* ── chips ── */
const chipBox = ref<HTMLElement | null>(null)
const chipKey = (c: Pick<Chip, 'key' | 'value'>) => `${c.key}:${c.value}`
async function remove(chip: Chip, index: number) {
  // B-FILTER-7: the focus goes to the next chip's ✕ (else the previous one), else the search — never lost; the target is
  // chosen before the commit, by its key, so a chip still fading out is never it
  const list = shownChips.value
  const next = list[index + 1] ?? list[index - 1] ?? null
  commit(removeChip(props.filters, values.value, chip))
  await nextTick()
  const el = next ? chipBox.value?.querySelector<HTMLElement>(`[data-chip="${CSS.escape(chipKey(next))}"] .tb-chip-x`) : null
  ;(el ?? searchInput.value)?.focus()
}
function clearAll() {
  commit(clearValues(props.filters))
  showAllChips.value = false
  void nextTick(() => searchInput.value?.focus())
}

/* ── «Այլ ֆիլտրեր» (web) ── */
const moreOpen = ref(false)
const moreRoot = ref<HTMLElement | null>(null)
useOutside(moreRoot, moreOpen, () => (moreOpen.value = false))
const moreOn = computed(() => moreDefs.value.some((d) => isActive(d, values.value)))
watch(moreOpen, async (o) => {
  if (!o) return
  await nextTick()
  // B-FILTER-13: the chosen option (or the first) takes the focus; ↑ ↓ move
  const items = moreRoot.value?.querySelectorAll<HTMLElement>('.tb-pop .dropdown-item')
  ;(moreRoot.value?.querySelector<HTMLElement>('.tb-pop [aria-checked=true]') ?? items?.[0])?.focus()
})
function onMoreKey(e: KeyboardEvent) {
  if (!moreOpen.value || (e.key !== 'ArrowDown' && e.key !== 'ArrowUp')) return
  e.preventDefault()
  const items = [...(moreRoot.value?.querySelectorAll<HTMLElement>('.tb-pop .dropdown-item') ?? [])]
  const i = items.indexOf(document.activeElement as HTMLElement)
  items[(i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus()
}
function pickMore(d: FilterDef, v: string) {
  const cur = valuesOf(d, values.value)
  const next = d.multiple ? toggleValue(cur, v, d.options.map((o) => o.value)) : cur[0] === v && !(d.default ?? []).includes(v) ? [] : [v]
  setOne(d.key, next)
}

/* ── the phone sheet: a draft, applied in one step ── */
const sheetOpen = ref(false)
const sheetPanel = ref<HTMLElement | null>(null)
const draft = ref<FilterValues>({})
const counted = ref<number | null>(null)
const counting = ref(false)
const tickets = latestOnly()
let countTimer: ReturnType<typeof setTimeout> | null = null
useLayer(sheetOpen, sheetPanel, () => (sheetOpen.value = false), () => true, 'sheet')
const sheetDuration = computed(() => ({ enter: motionMs(MOTION.slow), leave: motionMs(MOTION.fast) }))
const nActive = computed(() => activeCount(props.filters, values.value))

function openSheet() {
  draft.value = normalizeValues(props.filters, values.value)
  sheetOpen.value = true
}
function toggleDraft(d: FilterDef, v: string) {
  const cur = valuesOf(d, draft.value)
  const next = d.multiple ? toggleValue(cur, v, d.options.map((o) => o.value)) : cur[0] === v && !(d.default ?? []).includes(v) ? [] : [v]
  draft.value = normalizeValues(props.filters, { ...draft.value, [d.key]: next })
}
function clearDraft() {
  draft.value = clearValues(props.filters)
}
function apply() {
  commit(draft.value)
  sheetOpen.value = false
}
watch(
  [draft, sheetOpen],
  () => {
    if (countTimer) clearTimeout(countTimer)
    if (!sheetOpen.value || !props.count) {
      tickets.take() // a late answer after the close is dropped
      counted.value = null
      counting.value = false
      return
    }
    counting.value = true
    counted.value = null // B-FILTER-21: «Կիրառել» and a spinner while counting, never a stale number
    const ticket = tickets.take()
    countTimer = setTimeout(async () => {
      try {
        const n = await props.count!(draft.value)
        if (tickets.isLatest(ticket)) counted.value = n
      } catch {
        // B-FILTER-22: a failed count never blocks «Կիրառել»
        if (tickets.isLatest(ticket)) counted.value = null
      } finally {
        if (tickets.isLatest(ticket)) counting.value = false
      }
    }, COUNT_DEBOUNCE)
  },
  { deep: true },
)
onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer)
  if (countTimer) clearTimeout(countTimer)
})
defineExpose({ openSheet, apply, clearAll, draft, typed, searchNow })
</script>

<template>
  <div class="tb-filterbar" :class="{ 'is-phone': phone }" role="search" :aria-label="label">
    <div class="tb-filterbar-row">
      <div v-if="searchable" class="input-icon tb-filterbar-search">
        <span class="input-icon-addon"><IconSearch :size="18" stroke-width="1.75" /></span>
        <input
          ref="searchInput"
          v-model="typed"
          type="search"
          class="form-control"
          :class="{ 'pe-5': typed }"
          :placeholder="searchPlaceholder ?? t('ui.search')"
          :aria-label="searchPlaceholder ?? t('ui.search')"
          @input="onType"
          @keydown.enter.prevent="searchNow"
          @keydown.esc.prevent
        />
        <Transition name="tb-chip">
          <button
            v-if="typed"
            v-press
            type="button"
            class="btn btn-icon btn-sm btn-quiet tb-hit tb-search-x"
            :aria-label="t('ui.clear')"
            :title="t('ui.clear')"
            @click="clearSearch"
          >
            <IconX :size="14" />
          </button>
        </Transition>
      </div>

      <template v-if="!phone">
        <TFilterDropdown
          v-for="d in inlineDefs"
          :key="d.key"
          :name="d.label"
          :options="d.options"
          :multiple="d.multiple"
          :model-value="isActive(d, values) ? valuesOf(d, values) : []"
          @update:model-value="setOne(d.key, $event)"
        />
        <div v-if="moreDefs.length" ref="moreRoot" class="dropdown d-inline-block position-relative" @keydown="onMoreKey">
          <button
            v-press
            type="button"
            class="btn btn-quiet tb-filter"
            :class="{ 'is-on': moreOn }"
            :aria-expanded="moreOpen"
            aria-haspopup="menu"
            @click="moreOpen = !moreOpen"
          >
            {{ t('ui.filter.more') }}
            <IconChevronDown :size="16" class="ms-1 tb-chevron" :class="{ 'is-open': moreOpen }" aria-hidden="true" />
          </button>
          <Transition name="tb-pop">
            <div v-if="moreOpen" class="dropdown-menu tb-pop tb-more show" role="menu" :aria-label="t('ui.filter.more')">
              <template v-for="d in moreDefs" :key="d.key">
                <div class="dropdown-header">{{ d.label }}</div>
                <button
                  v-for="o in d.options"
                  :key="o.value"
                  v-press.tint
                  type="button"
                  class="dropdown-item d-flex align-items-center gap-2"
                  :role="d.multiple ? 'menuitemcheckbox' : 'menuitemradio'"
                  :aria-checked="valuesOf(d, values).includes(o.value)"
                  @click="pickMore(d, o.value)"
                >
                  <span style="width: 16px" class="d-inline-flex"><IconCheck v-if="valuesOf(d, values).includes(o.value)" :size="16" /></span>
                  <span class="flex-fill"><TBadge v-if="o.tone" :tone="o.tone">{{ o.label }}</TBadge><template v-else>{{ o.label }}</template></span>
                  <span v-if="o.count !== undefined" class="text-secondary tb-num">{{ o.count }}</span>
                </button>
              </template>
            </div>
          </Transition>
        </div>
      </template>
      <button
        v-else
        v-press
        type="button"
        class="btn btn-quiet tb-filter"
        :class="{ 'is-on': nActive > 0 }"
        aria-haspopup="dialog"
        :aria-expanded="sheetOpen"
        @click="openSheet"
      >
        <IconAdjustmentsHorizontal :size="18" stroke-width="1.75" class="me-1" aria-hidden="true" />
        {{ t('ui.filter.title') }}
      </button>
      <div v-if="$slots.end" class="tb-filterbar-end"><slot name="end" /></div>
    </div>

    <div v-if="chips.length" ref="chipBox" class="tb-chips" :aria-label="t('ui.filter.chosen')" role="group">
      <TransitionGroup name="tb-chip">
        <span v-for="(c, i) in shownChips" :key="chipKey(c)" class="tb-chip" :data-chip="chipKey(c)">
          <span class="text-secondary">{{ c.filter }}:</span>
          <span>{{ c.label }}</span>
          <button v-press type="button" class="tb-chip-x tb-hit" :aria-label="t('ui.filter.remove', { label: `${c.filter}: ${c.label}` })" @click="remove(c, i)">
            <IconX :size="14" aria-hidden="true" />
          </button>
        </span>
      </TransitionGroup>
      <button v-if="chips.length > MAX_CHIPS && !showAllChips" v-press type="button" class="btn btn-sm btn-quiet" @click="showAllChips = true">
        {{ t('ui.filter.showMore', { n: chips.length - MAX_CHIPS }) }}
      </button>
      <button v-if="filtered" v-press type="button" class="btn btn-sm btn-quiet" @click="clearAll">{{ t('ui.clearFilters') }}</button>
    </div>

    <Teleport to="body">
      <Transition name="tb-sheet" :duration="sheetDuration">
        <div v-if="sheetOpen" class="tb-layer">
          <div class="offcanvas-backdrop show" />
          <div ref="sheetPanel" class="tb-sheet" role="dialog" aria-modal="true" :aria-labelledby="`${uid}-sheet`" tabindex="-1">
            <div class="tb-sheet-head tb-win-head">
              <h2 :id="`${uid}-sheet`" class="m-0 h3">{{ t('ui.filter.title') }}</h2>
              <button v-press type="button" class="btn btn-icon btn-quiet" :aria-label="t('ui.close')" :title="t('ui.close')" @click="sheetOpen = false">
                <IconX :size="18" />
              </button>
            </div>
            <div class="tb-sheet-body">
              <fieldset v-for="d in filters" :key="d.key" class="tb-sheet-group">
                <legend>{{ d.label }}</legend>
                <button
                  v-for="o in d.options"
                  :key="o.value"
                  v-press.tint
                  type="button"
                  class="tb-sheet-option"
                  :class="{ 'is-on': valuesOf(d, draft).includes(o.value) }"
                  :role="d.multiple ? 'checkbox' : 'radio'"
                  :aria-checked="valuesOf(d, draft).includes(o.value)"
                  @click="toggleDraft(d, o.value)"
                >
                  <span class="flex-fill text-start"><TBadge v-if="o.tone" :tone="o.tone">{{ o.label }}</TBadge><template v-else>{{ o.label }}</template></span>
                  <span v-if="o.count !== undefined" class="text-secondary tb-num">{{ o.count }}</span>
                  <IconCheck v-if="valuesOf(d, draft).includes(o.value)" :size="20" aria-hidden="true" />
                </button>
              </fieldset>
            </div>
            <div class="tb-sheet-foot">
              <TButton @click="clearDraft">{{ t('ui.clearFilters') }}</TButton>
              <TButton variant="main" class="flex-fill" @click="apply">
                {{ counted === null ? t('ui.filter.apply') : t('ui.filter.applyCount', { n: counted }) }}
                <span v-if="counting" class="spinner-border spinner-border-sm ms-2" aria-hidden="true" />
              </TButton>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>
