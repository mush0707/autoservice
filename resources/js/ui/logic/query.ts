import type { BadgeTone } from '../TBadge.vue'

/**
 * A list's committed state in its URL (B-FILTER-28…32, B-PAGE-4): the search, the filters, the sort and the page
 * live in the query string, one canonical URL per state — defaults, empty values and page 1 left out, a filter's
 * several values in their options' order. Kept apart from Inertia so it is tested alone; `useListQuery` moves it.
 */

/** `tone`: the option is a state drawn as its badge in the list (an order's status — B-FILTER-35, AS-009). */
export interface FilterOptionDef { value: string; label: string; count?: number; tone?: BadgeTone }
export interface FilterDef {
  key: string
  label: string
  options: FilterOptionDef[]
  /** Several values may be chosen (OR inside the filter; filters together are AND — B-FILTER-16). */
  multiple?: boolean
  /** The value(s) meaning «not filtered» (e.g. archive = active): no chip, left out of the URL (B-FILTER-10). */
  default?: string[]
}

/** Chosen values per filter key; a key missing or `[]` means the filter's default. */
export type FilterValues = Record<string, string[]>

export interface ListState {
  search: string
  values: FilterValues
  sort: string | null
  page: number
}

/** The values of one filter as the law reads them: its options' order, unknown values dropped, default when empty. */
export function valuesOf(def: FilterDef, values: FilterValues): string[] {
  const chosen = new Set(values[def.key] ?? [])
  const known = def.options.map((o) => o.value).filter((v) => chosen.has(v))
  const one = def.multiple ? known : known.slice(0, 1)
  return one.length ? one : [...(def.default ?? [])]
}

/** Is this filter away from its default? */
export function isActive(def: FilterDef, values: FilterValues): boolean {
  const v = valuesOf(def, values)
  const d = def.default ?? []
  return v.length !== d.length || v.some((x, i) => x !== d[i])
}

/** Any filter (not the search) away from its default — «Մաքրել ֆիլտրերը» shows only then (B-FILTER-9). */
export function anyActive(defs: readonly FilterDef[], values: FilterValues): boolean {
  return defs.some((d) => isActive(d, values))
}

export interface Chip { key: string; value: string; filter: string; label: string }

/** One removable chip per chosen non-default value, in the filters' order (B-FILTER-6). */
export function chipsOf(defs: readonly FilterDef[], values: FilterValues): Chip[] {
  const out: Chip[] = []
  for (const d of defs) {
    if (!isActive(d, values)) continue
    for (const v of valuesOf(d, values)) {
      const o = d.options.find((x) => x.value === v)
      if (o) out.push({ key: d.key, value: v, filter: d.label, label: o.label })
    }
  }
  return out
}

/** Removes one chip's value; a single-choice filter goes back to its default. */
export function removeChip(defs: readonly FilterDef[], values: FilterValues, chip: Pick<Chip, 'key' | 'value'>): FilterValues {
  const d = defs.find((x) => x.key === chip.key)
  if (!d) return values
  const left = valuesOf(d, values).filter((v) => v !== chip.value)
  return normalizeValues(defs, { ...values, [chip.key]: d.multiple ? left : [] })
}

/** Every filter back to its default (the search and the sort stay — B-FILTER-9). */
export function clearValues(defs: readonly FilterDef[]): FilterValues {
  return normalizeValues(defs, {})
}

/** The values with every filter present, in order, defaults filled in. */
export function normalizeValues(defs: readonly FilterDef[], values: FilterValues): FilterValues {
  const out: FilterValues = {}
  for (const d of defs) out[d.key] = valuesOf(d, values)
  return out
}

/** How many filters (not values) are away from their default — the phone's «Զտիչներ» button reads it. */
export function activeCount(defs: readonly FilterDef[], values: FilterValues): number {
  return defs.filter((d) => isActive(d, values)).length
}

/** The query string of a state, canonical (B-FILTER-30): `q`, then the filters in their order, `sort`, `page`. */
export function buildQuery(defs: readonly FilterDef[], state: Partial<ListState>): string {
  const p = new URLSearchParams()
  const q = (state.search ?? '').trim()
  if (q) p.append('q', q)
  for (const d of defs) {
    if (!isActive(d, state.values ?? {})) continue
    const v = valuesOf(d, state.values ?? {})
    if (d.multiple) v.forEach((x) => p.append(`${d.key}[]`, x))
    else if (v[0] !== undefined) p.append(d.key, v[0])
  }
  if (state.sort) p.append('sort', state.sort)
  if (state.page && state.page > 1) p.append('page', String(state.page))
  return p.toString()
}

/** The query keys a list owns (`q`, `sort`, `page`, each filter's `key` and `key[]`); the page's others are kept. */
export function ownedKeys(defs: readonly FilterDef[]): Set<string> {
  return new Set(['q', 'sort', 'page', ...defs.flatMap((d) => [d.key, `${d.key}[]`])])
}

/** The state a query string holds (the inverse of buildQuery; Back / Forward rebuild the controls from it — B-FILTER-32). */
export function parseQuery(defs: readonly FilterDef[], query: string): ListState {
  const p = new URLSearchParams(query.startsWith('?') ? query.slice(1) : query)
  const values: FilterValues = {}
  for (const d of defs) {
    const raw = [...p.getAll(`${d.key}[]`), ...p.getAll(d.key)]
    values[d.key] = valuesOf(d, { [d.key]: raw })
  }
  const page = Number.parseInt(p.get('page') ?? '1', 10)
  return { search: p.get('q') ?? '', values, sort: p.get('sort'), page: Number.isFinite(page) && page > 1 ? page : 1 }
}

/** The URL of a state on `path` (no `?` when the state is the default one). */
export function listUrl(path: string, defs: readonly FilterDef[], state: Partial<ListState>): string {
  const q = buildQuery(defs, state)
  return q ? `${path}?${q}` : path
}

/**
 * A request that runs late must never overwrite a newer one (B-SEARCH-10, B-FILTER-20): each call takes a
 * ticket; only the latest ticket's answer is applied.
 */
export function latestOnly() {
  let n = 0
  return {
    take: () => ++n,
    isLatest: (ticket: number) => ticket === n,
  }
}
