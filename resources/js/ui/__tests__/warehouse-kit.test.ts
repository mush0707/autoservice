import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { h, nextTick } from 'vue'
import TDataTable from '../TDataTable.vue'
import TTree from '../TTree.vue'
import TSegmented from '../TSegmented.vue'
import TInput from '../TInput.vue'
import { mountKit } from '@/test/helpers'
import type { Column } from '../logic/table'

/** The kit's additions of AS-003 (the warehouse's screens): TDataTable's server pages and stacked list, TTree's words and
 *  reveal() (B-PLACES-2, -3, -9) and its keyboard path (BACKLOG B-01), TSegmented's alert count, TInput's append. */
type P = { id: number; name: string; archived: boolean }
const rows: P[] = Array.from({ length: 30 }, (_, i) => ({ id: i + 1, name: `Մաս ${i + 1}`, archived: i === 0 }))
const columns: Column<P>[] = [{ key: 'name', label: 'Անուն' }]

describe('TDataTable for a server-paged list', () => {
  beforeEach(() => vi.useFakeTimers())
  afterEach(() => vi.useRealTimers())

  it('shows every row it is given, no own toolbar or pages, the page’s footer instead', () => {
    const w = mountKit(TDataTable, {
      props: { columns, rows, rowKey: 'id', label: 'Parts', serverPaged: true, pageSize: 20 },
    })
    expect(w.findAll('tbody tr')).toHaveLength(30)
    expect(w.find('input[type="search"]').exists()).toBe(false)
    expect(w.find('.pagination').exists()).toBe(false)
  })

  it('draws a stacked list by the item slot, with the same press, row class and highlight', async () => {
    const w = mountKit({
      render: () =>
        h(
          TDataTable as never,
          { columns, rows: rows.slice(0, 3), rowKey: 'id', label: 'Parts', serverPaged: true, stacked: true, clickable: true, flash: [2], rowClass: (r: P) => (r.archived ? 'tb-row-archived' : undefined) },
          { item: ({ row }: { row: P }) => h('span', { class: 'it' }, row.name), footer: () => h('div', { class: 'foot' }, 'pages') },
        ),
    })
    await nextTick()
    const items = w.findAll('.list-group-item')
    expect(items).toHaveLength(3)
    expect(w.find('table').exists()).toBe(false)
    expect(items[0]!.classes()).toContain('tb-row-archived')
    expect(items[1]!.classes()).toContain('tb-flash')
    expect(w.find('.foot').exists()).toBe(true)
    await items[2]!.trigger('click')
    vi.advanceTimersByTime(200)
    const table = w.findComponent(TDataTable as never) as unknown as { emitted: (e: string) => P[][] }
    expect(table.emitted('row-click')[0]![0]!.id).toBe(3)
  })
})

describe('TTree for the places', () => {
  const nodes = [
    { id: 'r:1', label: 'Մաշվող', code: 'A', meta: '3 մաս', children: [{ id: 'k:10', label: 'Կոճղակներ', code: 'A-03', meta: 'դատարկ', muted: true }] },
    { id: 'r:2', label: 'Ֆիլտրեր', code: 'B', meta: '0 մաս', children: [{ id: 'k:20', label: '', code: 'B-01' }] },
  ]
  it('says each count in words (B-PLACES-2) and mutes a switched-off place', () => {
    const w = mountKit(TTree, { props: { nodes, label: 'Places' } })
    expect(w.text()).toContain('3 մաս')
    expect(w.find('.badge').exists()).toBe(false)
  })
  it('reveal() opens the parents of a place reached by a link (B-PLACES-3, -9)', async () => {
    const w = mountKit(TTree, { props: { nodes, label: 'Places' } })
    expect(w.text()).not.toContain('A-03')
    ;(w.vm as unknown as { reveal: (id: string) => void }).reveal('k:10')
    await nextTick()
    expect(w.text()).toContain('A-03')
    expect(w.find('[data-id="k:10"]').classes()).toContain('text-secondary')
  })
  it('→ opens and ← closes a branch from the keyboard (B-TREE-5, BACKLOG B-01)', async () => {
    const w = mountKit(TTree, { props: { nodes, label: 'Places' } })
    const row = w.get('[data-id="r:2"]')
    await row.trigger('keydown', { key: 'ArrowRight' })
    expect(w.find('[data-id="k:20"]').exists()).toBe(true)
    await row.trigger('keydown', { key: 'ArrowLeft' })
    expect(w.find('[data-id="k:20"]').exists()).toBe(false)
  })
})

describe('TSegmented and TInput additions', () => {
  it('an alert count is an amber badge with its number', () => {
    const w = mountKit(TSegmented, { props: { modelValue: 'a', label: 'Tabs', options: [{ value: 'a', label: 'Ա' }, { value: 'b', label: 'Բ', count: 4, alert: true }] } })
    expect(w.get('.badge.bg-orange').text()).toBe('4')
  })
  it('an append slot sits inside the field’s border; inputmode reaches the input', () => {
    const w = mountKit({ render: () => h(TInput as never, { label: 'Գին', inputmode: 'numeric' }, { append: () => h('span', '֏') }) })
    expect(w.find('.input-group .input-group-text').text()).toBe('֏')
    expect(w.get('input').attributes('inputmode')).toBe('numeric')
  })
})
