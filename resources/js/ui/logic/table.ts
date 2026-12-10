/** DataTable's logic, kept apart from the markup so it is tested alone. */

export type Row = Record<string, unknown>
export type SortDir = 'asc' | 'desc'
export interface SortState { key: string; dir: SortDir }

export interface Column<R extends Row = Row> {
  key: string
  label: string
  sortable?: boolean
  /** Included in the free-text search (default: true for string columns). */
  searchable?: boolean
  align?: 'start' | 'end' | 'center'
  /** The value that sorting and searching use, when the cell shows something else. */
  value?: (row: R) => unknown
  /** Numeric cells (quantities, money) align right and use tabular figures. */
  numeric?: boolean
  width?: string
}

export interface FilterOption { value: string; label: string }
export interface TableFilter<R extends Row = Row> {
  key: string
  label: string
  options: FilterOption[]
  /** Several values may be chosen (default: one). */
  multiple?: boolean
  /** How a row matches a chosen value (default: String(row[key]) === value). */
  match?: (row: R, value: string) => boolean
}

/** Chosen values per filter key; an empty list means «not filtered». */
export type FilterValues = Record<string, string[]>

export function cellValue<R extends Row>(row: R, col: Pick<Column<R>, 'key' | 'value'>): unknown {
  return col.value ? col.value(row) : row[col.key]
}

const collator = new Intl.Collator(['hy', 'en', 'ru'], { numeric: true, sensitivity: 'base' })

/** Compares two cell values: empty last, numbers as numbers, text by the Armenian-aware collator. */
export function compareValues(a: unknown, b: unknown): number {
  const ea = a === null || a === undefined || a === ''
  const eb = b === null || b === undefined || b === ''
  if (ea || eb) return ea === eb ? 0 : ea ? 1 : -1
  if (typeof a === 'number' && typeof b === 'number') return a - b
  if (a instanceof Date && b instanceof Date) return a.getTime() - b.getTime()
  if (typeof a === 'boolean' && typeof b === 'boolean') return Number(a) - Number(b)
  return collator.compare(String(a), String(b))
}

/** A stable sort; empty values stay last in both directions. */
export function sortRows<R extends Row>(rows: readonly R[], columns: readonly Column<R>[], sort: SortState | null): R[] {
  const out = rows.map((row, i) => ({ row, i }))
  if (!sort) return out.map((x) => x.row)
  const col = columns.find((c) => c.key === sort.key) ?? { key: sort.key }
  const sign = sort.dir === 'asc' ? 1 : -1
  out.sort((x, y) => {
    const a = cellValue(x.row, col)
    const b = cellValue(y.row, col)
    const ea = a === null || a === undefined || a === ''
    const eb = b === null || b === undefined || b === ''
    if (ea || eb) return ea === eb ? x.i - y.i : ea ? 1 : -1
    return compareValues(a, b) * sign || x.i - y.i
  })
  return out.map((x) => x.row)
}

/** The next sort after a header press: none → asc → desc → none. */
export function nextSort(current: SortState | null, key: string): SortState | null {
  if (!current || current.key !== key) return { key, dir: 'asc' }
  if (current.dir === 'asc') return { key, dir: 'desc' }
  return null
}

function normalise(s: string): string {
  return s.toLocaleLowerCase('hy').normalize('NFKD').replace(/\s+/g, ' ').trim()
}

/** Every word of the query must be found in one of the searchable cells. */
export function searchRows<R extends Row>(rows: readonly R[], columns: readonly Column<R>[], query: string): R[] {
  const words = normalise(query).split(' ').filter(Boolean)
  if (!words.length) return [...rows]
  const cols = columns.filter((c) => c.searchable !== false)
  return rows.filter((row) => {
    const hay = normalise(cols.map((c) => String(cellValue(row, c) ?? '')).join(' \u0001 '))
    return words.every((w) => hay.includes(w))
  })
}

/** Rows that match every active filter; inside one filter, any chosen value matches. */
export function filterRows<R extends Row>(rows: readonly R[], filters: readonly TableFilter<R>[], values: FilterValues): R[] {
  const active = filters.filter((f) => (values[f.key] ?? []).length > 0)
  if (!active.length) return [...rows]
  return rows.filter((row) =>
    active.every((f) => {
      const chosen = values[f.key]!
      return chosen.some((v) => (f.match ? f.match(row, v) : String(row[f.key] ?? '') === v))
    }),
  )
}

export function isFiltered(values: FilterValues, query: string): boolean {
  return query.trim() !== '' || Object.values(values).some((v) => v.length > 0)
}

export interface Page<R> { rows: R[]; page: number; pages: number; total: number; from: number; to: number }

/** Clamps the page into range; `from` / `to` are 1-based for «1–20 of 57». */
export function paginate<R>(rows: readonly R[], page: number, size: number): Page<R> {
  const total = rows.length
  const pages = Math.max(1, Math.ceil(total / size))
  const p = Math.min(Math.max(1, Math.floor(page) || 1), pages)
  const start = (p - 1) * size
  const slice = rows.slice(start, start + size)
  return { rows: slice, page: p, pages, total, from: total ? start + 1 : 0, to: start + slice.length }
}

/** The page buttons to draw: first, last, the current ±1, gaps as null. */
export function pageList(page: number, pages: number): (number | null)[] {
  if (pages <= 7) return Array.from({ length: pages }, (_, i) => i + 1)
  const set = new Set([1, pages, page - 1, page, page + 1].filter((p) => p >= 1 && p <= pages))
  const sorted = [...set].sort((a, b) => a - b)
  const out: (number | null)[] = []
  sorted.forEach((p, i) => {
    if (i > 0 && p - sorted[i - 1]! > 1) out.push(null)
    out.push(p)
  })
  return out
}
