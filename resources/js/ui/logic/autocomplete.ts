/** Autocomplete's state machine, apart from the markup: debounced async search, stale answers dropped,
 *  a keyboard cursor over the found items plus the «+ Add new …» row. */
import { computed, ref, type Ref } from 'vue'
import { AUTOCOMPLETE_DEBOUNCE } from '../motion'

/**
 * A found item. `disabled` is the reason it cannot be picked («Կոդ չկա» — B-AUTO-12): the row is greyed with it, the
 * cursor still reaches it, a press never picks it; `action` names the way to fix it (a press on the row runs it).
 */
export interface AcItem { value: string; label: string; hint?: string; disabled?: string; action?: string; /** What the page's `item` slot draws (B-AUTO-13). */ data?: unknown }
export type AcSource = (query: string, signal: AbortSignal) => Promise<AcItem[]>

export interface AcOptions {
  source: AcSource
  /** Offer «+ Add new «query»» as the last row when the query is not an exact match. */
  canCreate: Ref<boolean>
  debounceMs?: number
  minChars?: number
}

export function useAutocomplete(opts: AcOptions) {
  const query = ref('')
  const items = ref<AcItem[]>([])
  const loading = ref(false)
  const error = ref(false)
  const open = ref(false)
  const cursor = ref(-1)
  let seq = 0
  let timer: ReturnType<typeof setTimeout> | null = null
  let ctrl: AbortController | null = null
  const debounce = opts.debounceMs ?? AUTOCOMPLETE_DEBOUNCE
  const minChars = opts.minChars ?? 0

  const createRow = computed(() => {
    const q = query.value.trim()
    if (!opts.canCreate.value || !q || loading.value) return false
    return !items.value.some((i) => i.label.trim().toLocaleLowerCase('hy') === q.toLocaleLowerCase('hy'))
  })
  /** Rows the cursor walks: the items, then the create row. */
  const rowCount = computed(() => items.value.length + (createRow.value ? 1 : 0))

  async function run(q: string) {
    const my = ++seq
    ctrl?.abort()
    ctrl = new AbortController()
    loading.value = true
    error.value = false
    try {
      const found = await opts.source(q, ctrl.signal)
      if (my !== seq) return
      items.value = found
      // the cursor starts on the first item that can be picked (B-AUTO-12), else the create row, else the first row
      const first = found.findIndex((i) => !i.disabled)
      // (the create row is read as it will stand once loading ends — `createRow` waits for it)
      const q2 = q.trim().toLocaleLowerCase('hy')
      const create = opts.canCreate.value && !!q2 && !found.some((i) => i.label.trim().toLocaleLowerCase('hy') === q2)
      cursor.value = first >= 0 ? first : create ? found.length : found.length ? 0 : -1
    } catch (e) {
      if (my !== seq || (e as Error)?.name === 'AbortError') return
      items.value = []
      error.value = true
      cursor.value = -1
    } finally {
      if (my === seq) loading.value = false
    }
  }

  function search(q: string) {
    query.value = q
    open.value = true
    if (timer) clearTimeout(timer)
    if (q.trim().length < minChars) {
      seq++
      items.value = []
      loading.value = false
      cursor.value = -1
      return
    }
    loading.value = true
    timer = setTimeout(() => void run(q.trim()), debounce)
  }

  function move(delta: 1 | -1) {
    if (!open.value) {
      search(query.value)
      return
    }
    const n = rowCount.value
    if (!n) return
    cursor.value = cursor.value < 0 ? (delta > 0 ? 0 : n - 1) : (cursor.value + delta + n) % n
  }

  /** What Enter picks: an item, the create row, or nothing. */
  function current(): { kind: 'item'; item: AcItem } | { kind: 'create'; label: string } | null {
    if (!open.value || cursor.value < 0) return null
    if (cursor.value < items.value.length) return { kind: 'item', item: items.value[cursor.value]! }
    if (createRow.value) return { kind: 'create', label: query.value.trim() }
    return null
  }

  function close() {
    open.value = false
    cursor.value = -1
  }

  function dispose() {
    if (timer) clearTimeout(timer)
    ctrl?.abort()
    seq++
  }

  return { query, items, loading, error, open, cursor, createRow, rowCount, search, move, current, close, dispose }
}
