import { describe, expect, it } from 'vitest'
import { filterRows, isFiltered, nextSort, pageList, paginate, searchRows, sortRows, type Column, type TableFilter } from '../logic/table'

type P = { id: string; name: string; brand: string; qty: number | null; section: string }
const rows: P[] = [
  { id: '1', name: 'Յուղի ֆիլտր', brand: 'Bosch', qty: 6, section: 'engine' },
  { id: '2', name: 'Օդի ֆիլտր', brand: 'Mann', qty: 12, section: 'engine' },
  { id: '3', name: 'Արգելակի կոճղակներ', brand: 'TRW', qty: null, section: 'brakes' },
  { id: '4', name: 'Մոմ', brand: 'Bosch', qty: 40, section: 'electrics' },
  { id: '5', name: 'Բջջային լար', brand: 'Bosch', qty: 6, section: 'electrics' },
]
const cols: Column<P>[] = [
  { key: 'name', label: 'Name', sortable: true },
  { key: 'brand', label: 'Brand', sortable: true },
  { key: 'qty', label: 'Qty', sortable: true, numeric: true },
  { key: 'section', label: 'Section', searchable: false },
]

describe('sortRows', () => {
  it('sorts numbers as numbers, keeps equal rows in their order, puts empty values last', () => {
    expect(sortRows(rows, cols, { key: 'qty', dir: 'asc' }).map((r) => r.id)).toEqual(['1', '5', '2', '4', '3'])
  })
  it('descending keeps empty values last too', () => {
    expect(sortRows(rows, cols, { key: 'qty', dir: 'desc' }).map((r) => r.id)).toEqual(['4', '2', '1', '5', '3'])
  })
  it('sorts Armenian text by the Armenian alphabet', () => {
    // the Armenian order: Ա Բ … Մ Յ … Օ
    expect(sortRows(rows, cols, { key: 'name', dir: 'asc' }).map((r) => r.name[0])).toEqual(['Ա', 'Բ', 'Մ', 'Յ', 'Օ'])
  })
  it('uses a column value() when given and leaves the input untouched', () => {
    const c: Column<P>[] = [{ key: 'len', label: 'L', value: (r) => r.name.length }]
    const copy = [...rows]
    const out = sortRows(rows, c, { key: 'len', dir: 'asc' })
    expect(out[0]!.name).toBe('Մոմ')
    expect(rows).toEqual(copy)
  })
  it('returns the rows as they are with no sort', () => {
    expect(sortRows(rows, cols, null).map((r) => r.id)).toEqual(['1', '2', '3', '4', '5'])
  })
})

describe('nextSort', () => {
  it('cycles none → asc → desc → none, and a new column starts at asc', () => {
    const a = nextSort(null, 'qty')
    expect(a).toEqual({ key: 'qty', dir: 'asc' })
    const b = nextSort(a, 'qty')
    expect(b).toEqual({ key: 'qty', dir: 'desc' })
    expect(nextSort(b, 'qty')).toBeNull()
    expect(nextSort(b, 'name')).toEqual({ key: 'name', dir: 'asc' })
  })
})

describe('searchRows', () => {
  it('finds every word in any searchable cell, case-insensitive', () => {
    expect(searchRows(rows, cols, 'ֆիլտր bosch').map((r) => r.id)).toEqual(['1'])
    expect(searchRows(rows, cols, '  ՖԻԼՏՐ ').map((r) => r.id)).toEqual(['1', '2'])
  })
  it('skips columns marked searchable: false', () => {
    expect(searchRows(rows, cols, 'electrics')).toEqual([])
  })
  it('an empty query keeps every row', () => {
    expect(searchRows(rows, cols, '   ')).toHaveLength(5)
  })
})

describe('filterRows', () => {
  const filters: TableFilter<P>[] = [
    { key: 'brand', label: 'Brand', options: [], multiple: true },
    { key: 'qty', label: 'Stock', options: [], match: (r, v) => (v === 'none' ? !r.qty : (r.qty ?? 0) > 0) },
  ]
  it('any chosen value inside one filter, every active filter together', () => {
    expect(filterRows(rows, filters, { brand: ['Bosch', 'TRW'] }).map((r) => r.id)).toEqual(['1', '3', '4', '5'])
    expect(filterRows(rows, filters, { brand: ['Bosch', 'TRW'], qty: ['none'] }).map((r) => r.id)).toEqual(['3'])
  })
  it('an empty choice does not filter', () => {
    expect(filterRows(rows, filters, { brand: [] })).toHaveLength(5)
  })
  it('isFiltered sees a search or a chosen value', () => {
    expect(isFiltered({ brand: [] }, ' ')).toBe(false)
    expect(isFiltered({ brand: ['Bosch'] }, '')).toBe(true)
    expect(isFiltered({}, 'x')).toBe(true)
  })
})

describe('paginate / pageList', () => {
  const many = Array.from({ length: 57 }, (_, i) => i + 1)
  it('slices a page and counts «from–to of total»', () => {
    const p = paginate(many, 3, 20)
    expect([p.from, p.to, p.total, p.pages, p.rows.length]).toEqual([41, 57, 57, 3, 17])
  })
  it('clamps a page out of range', () => {
    expect(paginate(many, 9, 20).page).toBe(3)
    expect(paginate(many, 0, 20).page).toBe(1)
    expect(paginate([], 2, 20)).toMatchObject({ page: 1, pages: 1, from: 0, to: 0 })
  })
  it('draws first, last, the current ±1 and gaps', () => {
    expect(pageList(6, 12)).toEqual([1, null, 5, 6, 7, null, 12])
    expect(pageList(1, 12)).toEqual([1, 2, null, 12])
    expect(pageList(3, 5)).toEqual([1, 2, 3, 4, 5])
  })
})
