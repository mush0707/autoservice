import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { nextTick } from 'vue'
import TDataTable from '../TDataTable.vue'
import { mountKit } from '@/test/helpers'
import type { Column, TableFilter } from '../logic/table'

type P = { id: string; name: string; brand: string; qty: number }
const rows: P[] = [
  { id: '1', name: 'Յուղի ֆիլտր', brand: 'Bosch', qty: 6 },
  { id: '2', name: 'Օդի ֆիլտր', brand: 'Mann', qty: 12 },
  { id: '3', name: 'Արգելակի կոճղակներ', brand: 'TRW', qty: 0 },
  { id: '4', name: 'Մոմ', brand: 'Bosch', qty: 40 },
]
const columns: Column<P>[] = [
  { key: 'name', label: 'Անուն', sortable: true },
  { key: 'brand', label: 'Արտադրող' },
  { key: 'qty', label: 'Քանակ', sortable: true, numeric: true },
]
const filters: TableFilter<P>[] = [
  { key: 'brand', label: 'Արտադրող', options: ['Bosch', 'Mann', 'TRW'].map((b) => ({ value: b, label: b })), multiple: true },
]
const names = (w: ReturnType<typeof mountKit>) => w.findAll('tbody tr').map((r) => r.findAll('td')[0]!.text())
const base = { columns, rows, rowKey: 'id' as const, label: 'Parts', filters }

/** The search waits 300 ms after the last key (B-SEARCH-4). */
async function search(w: ReturnType<typeof mountKit>, q: string) {
  await w.get('input[type="search"]').setValue(q)
  vi.advanceTimersByTime(300)
  await nextTick()
}

describe('TDataTable', () => {
  beforeEach(() => vi.useFakeTimers())
  afterEach(() => vi.useRealTimers())

  it('a header press sorts asc → desc → none, with aria-sort', async () => {
    const w = mountKit(TDataTable, { props: base })
    const qty = w.get('[data-sort="qty"]')
    await qty.trigger('click')
    expect(names(w)).toEqual(['Արգելակի կոճղակներ', 'Յուղի ֆիլտր', 'Օդի ֆիլտր', 'Մոմ'])
    expect(w.findAll('th')[2]!.attributes('aria-sort')).toBe('ascending')
    await qty.trigger('click')
    expect(names(w)[0]).toBe('Մոմ')
    expect(w.findAll('th')[2]!.attributes('aria-sort')).toBe('descending')
    await qty.trigger('click')
    expect(names(w)).toEqual(rows.map((r) => r.name))
    w.unmount()
  })

  it('the search and a filter narrow the rows; nothing left → «clear filters» brings them back', async () => {
    const w = mountKit(TDataTable, { props: base })
    await w.get('input[type="search"]').setValue('ֆիլտր')
    expect(names(w)).toHaveLength(4) // not yet: the search waits for the typing to stop
    vi.advanceTimersByTime(300)
    await nextTick()
    expect(names(w)).toEqual(['Յուղի ֆիլտր', 'Օդի ֆիլտր'])
    await w.get('.tb-filter').trigger('click')
    await w.findAll('[role="option"]').find((o) => o.text() === 'TRW')!.trigger('click')
    await nextTick()
    expect(w.find('tbody').exists()).toBe(false)
    expect(w.text()).toContain('Այս ֆիլտրով ոչինչ չի գտնվել')
    // G-UX-14: the toolbar stays while a filter is on, even with zero results
    expect(w.find('input[type="search"]').exists()).toBe(true)
    await w.findAll('button').find((b) => b.text() === 'Մաքրել ֆիլտրերը')!.trigger('click')
    expect(names(w)).toHaveLength(4)
    w.unmount()
  })

  it('G-UX-14: no rows and nothing filtered → no toolbar, only the empty state', () => {
    const w = mountKit(TDataTable, { props: { ...base, rows: [], emptyTitle: 'Դեռ պահեստամաս չկա' } })
    expect(w.find('input[type="search"]').exists()).toBe(false)
    expect(w.find('.tb-filter').exists()).toBe(false)
    expect(w.text()).toContain('Դեռ պահեստամաս չկա')
    w.unmount()
  })

  it('loading shows a skeleton; error shows the retry and emits it', async () => {
    const w = mountKit(TDataTable, { props: { ...base, rows: [], loading: true } })
    // B-STATE-4: the skeleton's lines come only after 200 ms — a fast load never flashes them
    expect(w.find('.tb-skeleton').exists()).toBe(true)
    expect(w.find('.tb-skeleton .placeholder').exists()).toBe(false)
    vi.advanceTimersByTime(200)
    await nextTick()
    expect(w.find('.tb-skeleton .placeholder').exists()).toBe(true)
    expect(w.find('table').exists()).toBe(false)
    await w.setProps({ loading: false, error: true })
    await w.findAll('button').find((b) => b.text().includes('Կրկին փորձել'))!.trigger('click')
    expect(w.emitted('retry')).toHaveLength(1)
    w.unmount()
  })

  it('B-TABLE-9, B-STATE-6, -7: a refresh or a failed refresh keeps the rows, with a local sign', async () => {
    const w = mountKit(TDataTable, { props: { ...base, loading: true } })
    expect(names(w)).toHaveLength(4)
    expect(w.find('.tb-skeleton').exists()).toBe(false)
    expect(w.find('.tb-table-note').text()).toContain('Բեռնվում է')
    await w.setProps({ loading: false, error: true })
    expect(names(w)).toHaveLength(4)
    await w.get('.tb-table-note button').trigger('click')
    expect(w.emitted('retry')).toHaveLength(1)
    w.unmount()
  })

  it('G-UX-13: the pressed row stays drawn as chosen until its page opens', async () => {
    const w = mountKit(TDataTable, { props: { ...base, clickable: true } })
    const tr = w.findAll('tbody tr')[0]!
    await tr.trigger('click')
    vi.advanceTimersByTime(149)
    expect(tr.classes()).toContain('is-chosen')
    expect(w.emitted('row-click')).toBeUndefined()
    vi.advanceTimersByTime(1)
    expect(w.emitted('row-click')).toHaveLength(1)
    w.unmount()
  })

  it('pages by pageSize and shows «from–to of total»', async () => {
    const many = Array.from({ length: 25 }, (_, i) => ({ id: String(i), name: `Մաս ${i + 1}`, brand: 'Bosch', qty: i }))
    const w = mountKit(TDataTable, { props: { ...base, rows: many, pageSize: 10 } })
    expect(w.findAll('tbody tr')).toHaveLength(10)
    expect(w.text()).toContain('1–10՝ 25-ից')
    await w.get('[aria-label="Էջ 3"]').trigger('click')
    expect(w.findAll('tbody tr')).toHaveLength(5)
    expect(w.text()).toContain('21–25՝ 25-ից')
    // a new search goes back to page 1
    await search(w, 'Մաս')
    expect(w.text()).toContain('1–10՝ 25-ից')
    expect(w.get('[aria-current="page"]').text()).toBe('1')
    w.unmount()
  })

  it('a row press emits row-click; its menu emits the action without the row press', async () => {
    const w = mountKit(TDataTable, {
      props: { ...base, clickable: true, actions: [{ key: 'edit', label: 'Խմբագրել' }, { key: 'delete', label: 'Ջնջել', danger: true }] },
    })
    await w.findAll('tbody tr')[1]!.trigger('click')
    // G-UX-13 / B-ROW-2: the pressed row shows first, the page opens 150 ms later
    expect(w.emitted('row-click')).toBeUndefined()
    vi.advanceTimersByTime(150)
    expect(w.emitted('row-click')![0]).toEqual([rows[1]])
    await w.findAll('tbody tr')[0]!.get('button[aria-haspopup="menu"]').trigger('click')
    const del = w.findAll('[role="menuitem"]')[1]!
    expect(del.classes()).toContain('text-danger')
    await del.trigger('click')
    expect(w.emitted('action')![0]).toEqual(['delete', rows[0]])
    vi.advanceTimersByTime(150)
    expect(w.emitted('row-click')).toHaveLength(1)
    w.unmount()
  })

  it('B-ROWACT-3: a stacked (phone) row has its one «⋯», which never presses the row', async () => {
    const w = mountKit(TDataTable, {
      props: { ...base, clickable: true, stacked: true, actions: [{ key: 'price', label: 'Վաճառքի գին' }] },
    })
    const items = w.findAll('[role="listitem"]')
    expect(items).toHaveLength(4)
    await items[2]!.get('button[aria-haspopup="menu"]').trigger('click')
    await w.get('[role="menuitem"]').trigger('click')
    expect(w.emitted('action')![0]).toEqual(['price', rows[2]])
    vi.advanceTimersByTime(150)
    expect(w.emitted('row-click')).toBeUndefined()
    w.unmount()
  })

  it('B-FEEDBACK-1…4: `flash` lights the changed rows 2 s, then they fade out', async () => {
    const w = mountKit(TDataTable, { props: base })
    await w.setProps({ flash: ['2'] })
    const row = () => w.findAll('tbody tr')[1]!
    expect(row().classes()).toContain('tb-flash')
    vi.advanceTimersByTime(2000)
    await nextTick()
    expect(row().classes()).toContain('tb-flash-out')
    vi.advanceTimersByTime(300)
    await nextTick()
    expect(row().classes()).not.toContain('tb-flash-out')
    w.unmount()
  })
})
