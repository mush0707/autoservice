import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { listUrl, parseQuery, type FilterDef, type FilterValues, type ListState } from './logic/query'

/**
 * A list page's search / filters / sort / page, read from and written to its URL through Inertia (B-FILTER-29…46,
 * B-PAGE-4): the URL is the one truth — Back / Forward rebuild the controls from it. A search replaces the history
 * entry (B-FILTER-29); every other committed change pushes one (B-FILTER-30…36). Every change but a page change goes
 * back to page 1 (B-SEARCH-6). The page keeps its state and scroll (`preserveState`, `preserveScroll`); `only` names the
 * props a partial reload brings (the rows, the totals — B-FILTER-41).
 */
export function useListQuery(defs: () => readonly FilterDef[], opts: { only?: string[] } = {}) {
  const page = usePage()
  const url = computed(() => new URL(page.url, 'http://x'))
  const state = computed<ListState>(() => parseQuery(defs(), url.value.search))

  function commit(next: Partial<ListState>, replace = false) {
    const s: ListState = { ...state.value, page: 1, ...next }
    const to = listUrl(url.value.pathname, defs(), s)
    if (to === `${url.value.pathname}${url.value.search}`) return
    router.get(to, {}, { preserveState: true, preserveScroll: true, replace, only: opts.only })
  }

  const values = computed<FilterValues>({ get: () => state.value.values, set: (v) => commit({ values: v }) })
  const search = computed<string>({ get: () => state.value.search, set: (q) => commit({ search: q }, true) })
  const sort = computed<string | null>({ get: () => state.value.sort, set: (s) => commit({ sort: s }) })
  const pageNo = computed<number>({ get: () => state.value.page, set: (n) => commit({ page: n }) })
  return { state, values, search, sort, page: pageNo, commit }
}
