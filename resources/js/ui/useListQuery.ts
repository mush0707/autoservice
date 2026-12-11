import { computed, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { buildQuery, ownedKeys, parseQuery, type FilterDef, type FilterValues, type ListState } from './logic/query'

/**
 * A list page's search / filters / sort / page, read from and written to its URL through Inertia (B-FILTER-28…32,
 * B-PAGE-4): the URL is the one truth — Back / Forward rebuild the controls from it. A search replaces the history
 * entry; every other committed change pushes one (B-FILTER-29). Every change but a page change goes back to page 1
 * (B-SEARCH-6). The page keeps its state and scroll (`preserveState`, `preserveScroll`); `only` names the props a
 * partial reload brings (the rows, the totals — B-FILTER-31). Bringing the list's top into view after a change is the
 * page's (B-FILTER-25, B-PAG-3).
 * While a visit is on its way, the next change builds on it, not on the URL it leaves (a filter pressed during a
 * search keeps the search — B-FILTER-28); the page's other parameters (a tab) are kept.
 */
export function useListQuery(defs: () => readonly FilterDef[], opts: { only?: string[] } = {}) {
  const page = usePage()
  const url = computed(() => new URL(page.url, 'http://x'))
  const committed = computed<ListState>(() => parseQuery(defs(), url.value.search))
  /** The state of the visit on its way; null once it finished or was cancelled. */
  const pending = ref<ListState | null>(null)
  const state = computed<ListState>(() => pending.value ?? committed.value)

  function commit(next: Partial<ListState>, replace = false) {
    const s: ListState = { ...state.value, page: 1, ...next }
    const own = buildQuery(defs(), s)
    const keep = new URLSearchParams(url.value.search)
    for (const k of [...keep.keys()]) if (ownedKeys(defs()).has(k)) keep.delete(k)
    const q = [keep.toString(), own].filter(Boolean).join('&')
    const to = q ? `${url.value.pathname}?${q}` : url.value.pathname
    if (to === `${url.value.pathname}${url.value.search}` && !pending.value) return
    pending.value = s
    router.get(to, {}, {
      preserveState: true,
      preserveScroll: true,
      replace,
      only: opts.only,
      onFinish: () => {
        if (pending.value === s) pending.value = null
      },
    })
  }

  const values = computed<FilterValues>({ get: () => state.value.values, set: (v) => commit({ values: v }) })
  const search = computed<string>({ get: () => state.value.search, set: (q) => commit({ search: q }, true) })
  const sort = computed<string | null>({ get: () => state.value.sort, set: (s) => commit({ sort: s }) })
  const pageNo = computed<number>({ get: () => state.value.page, set: (n) => commit({ page: n }) })
  return { state, values, search, sort, page: pageNo, commit }
}
