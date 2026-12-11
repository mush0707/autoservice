import { afterEach, describe, expect, it, vi } from 'vitest'
import {
  activeCount,
  anyActive,
  buildQuery,
  chipsOf,
  clearValues,
  latestOnly,
  listUrl,
  parseQuery,
  removeChip,
  type FilterDef,
} from '../logic/query'
import { dirtyKeys, isDirty, leavesPage } from '../logic/dirty'
import { addToast, MAX_TOASTS, type Toast } from '../logic/toasts'
import { canStack, locksScroll, openLayers, popLayer, pushLayer, resetLayers } from '../layers'
import { afterPress, motionMs, MOTION_CEILING } from '../motion'
import { holdLeft } from '../press'

const defs: FilterDef[] = [
  { key: 'model', label: 'Մոդել', options: [{ value: '12', label: 'BYD Song Plus' }, { value: '14', label: 'BYD Seal' }] },
  { key: 'places', label: 'Տեղ', multiple: true, options: ['31', '32', '33'].map((v) => ({ value: v, label: `A-0${v}` })) },
  { key: 'archive', label: 'Արխիվ', default: ['active'], options: [{ value: 'active', label: 'Ակտիվ' }, { value: 'archived', label: 'Արխիվացված' }, { value: 'all', label: 'Բոլորը' }] },
]

describe('the list query in the URL (B-FILTER-29…32)', () => {
  it('builds one canonical URL: defaults, empties and page 1 left out; several values in the options order', () => {
    expect(buildQuery(defs, { search: '  brake ', values: { places: ['33', '31'], archive: ['active'] }, page: 1 })).toBe(
      'q=brake&places%5B%5D=31&places%5B%5D=33',
    )
    expect(listUrl('/warehouse/parts', defs, { values: { archive: ['active'] } })).toBe('/warehouse/parts')
    expect(buildQuery(defs, { values: { model: ['14'], archive: ['all'] }, sort: 'name', page: 2 })).toBe('model=14&archive=all&sort=name&page=2')
  })
  it('parses back what it built (Back / Forward rebuild the controls) and drops unknown values', () => {
    const q = buildQuery(defs, { search: 'կոճղակ', values: { model: ['12'], places: ['32', '31'] }, sort: 'qty', page: 3 })
    expect(parseQuery(defs, `?${q}&places[]=99`)).toEqual({
      search: 'կոճղակ',
      values: { model: ['12'], places: ['31', '32'], archive: ['active'] },
      sort: 'qty',
      page: 3,
    })
  })
  it('a single-choice filter keeps one value only', () => {
    expect(parseQuery(defs, 'model=12&model=14').values.model).toEqual(['12'])
  })
})

describe('chips and «Մաքրել ֆիլտրերը» (B-FILTER-6…10)', () => {
  const v = { model: ['12'], places: ['31', '33'], archive: ['active'] }
  it('one chip per chosen value; a default makes none', () => {
    expect(chipsOf(defs, v).map((c) => `${c.filter}: ${c.label}`)).toEqual(['Մոդել: BYD Song Plus', 'Տեղ: A-031', 'Տեղ: A-033'])
    expect(chipsOf(defs, { archive: ['active'] })).toEqual([])
    expect(chipsOf(defs, { archive: ['archived'] }).map((c) => c.label)).toEqual(['Արխիվացված'])
  })
  it('removing a chip drops that value only; a single filter goes back to its default', () => {
    expect(removeChip(defs, v, { key: 'places', value: '31' }).places).toEqual(['33'])
    expect(removeChip(defs, { archive: ['all'] }, { key: 'archive', value: 'all' }).archive).toEqual(['active'])
  })
  it('«clear» shows only off the defaults and resets every filter to its default', () => {
    expect(anyActive(defs, { archive: ['active'] })).toBe(false)
    expect(anyActive(defs, v)).toBe(true)
    expect(activeCount(defs, v)).toBe(2)
    expect(clearValues(defs)).toEqual({ model: [], places: [], archive: ['active'] })
  })
  it('B-SEARCH-10: only the latest request applies', () => {
    const l = latestOnly()
    const a = l.take()
    const b = l.take()
    expect([l.isLatest(a), l.isLatest(b)]).toEqual([false, true])
  })
})

describe('the unsaved-changes guard (B-FORM-8, B-GUARD-3)', () => {
  it('normalises: spaces, empty text and key order do not make a form dirty; a value brought back is clean', () => {
    expect(isDirty({ name: 'Յուղ', note: '' }, { note: null, name: '  Յուղ ' })).toBe(false)
    expect(dirtyKeys({ name: 'Յուղ', qty: 1 }, { name: 'Յուղի  ֆիլտր', qty: 1 })).toEqual(['name'])
    expect(isDirty({ fits: ['a', 'b'] }, { fits: ['a', 'b'] })).toBe(false)
  })
  it('only a GET that leaves the page is guarded', () => {
    const here = 'http://x/warehouse/parts/7/edit'
    expect(leavesPage({ method: 'get', url: '/warehouse' }, here)).toBe(true)
    expect(leavesPage({ method: 'put', url: '/warehouse/parts/7' }, here)).toBe(false)
    expect(leavesPage({ method: 'get', url: '/warehouse/parts/7/edit', only: ['stock'] }, here)).toBe(false)
    expect(leavesPage({ method: 'get', url: '/warehouse/parts/7/edit?tab=2', preserveState: true }, here)).toBe(false)
  })
})

describe('toasts (B-TOAST-4, -9)', () => {
  const t = (id: number, kind: Toast['kind']) => ({ id, kind, title: `${kind}${id}`, timeout: 1 })
  it('one per kind: a new one of the same kind replaces the old in its slot, its id kept', () => {
    let l = addToast([], t(1, 'success'))
    l = addToast(l, t(2, 'info'))
    l = addToast(l, t(3, 'success'))
    expect(l.map((x) => [x.id, x.title, x.rev])).toEqual([
      [1, 'success3', 1],
      [2, 'info2', 0],
    ])
  })
  it('never more than three', () => {
    let l: Toast[] = []
    for (const [i, k] of (['success', 'info', 'warning', 'danger'] as const).entries()) l = addToast(l, t(i, k))
    expect(l).toHaveLength(MAX_TOASTS)
    expect(l[0]!.kind).toBe('info')
  })
})

describe('the overlay stack (B-LAYER-2, B-MODAL-10, B-BASE-9)', () => {
  afterEach(() => resetLayers())
  it('a window never stacks over a window; a confirm and a popover may', () => {
    expect(canStack([], 'modal')).toBe(true)
    expect(canStack([{ kind: 'modal' }], 'modal')).toBe(false)
    expect(canStack([{ kind: 'panel' }], 'sheet')).toBe(false)
    expect(canStack([{ kind: 'modal' }], 'confirm')).toBe(true)
    expect(canStack([{ kind: 'modal' }], 'popover')).toBe(true)
    expect(locksScroll([{ kind: 'popover' }])).toBe(false)
    expect(locksScroll([{ kind: 'popover' }, { kind: 'panel' }])).toBe(true)
  })
  it('Escape closes only the uppermost layer, then the next', () => {
    const closed: string[] = []
    const a = pushLayer('modal', () => closed.push('modal'))
    const b = pushLayer('popover', () => closed.push('popover'))
    expect(document.body.style.overflow).toBe('hidden')
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    expect(closed).toEqual(['popover'])
    expect(openLayers()).toEqual(['modal', 'popover']) // the layer itself decides to close (it may refuse)
    popLayer(b)
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    expect(closed).toEqual(['popover', 'modal'])
    popLayer(a)
    expect(document.body.style.overflow).toBe('')
  })
  it('focus goes back to the opener, or to the fallback when the opener is gone (B-BASE-10)', () => {
    const btn = document.createElement('button')
    const other = document.createElement('button')
    document.body.append(btn, other)
    btn.focus()
    const id = pushLayer('modal', () => {})
    other.focus()
    popLayer(id)
    expect(document.activeElement).toBe(btn)
    btn.focus()
    const id2 = pushLayer('modal', () => {})
    btn.remove()
    popLayer(id2, { fallback: other })
    expect(document.activeElement).toBe(other)
    other.remove()
  })
})

describe('motion in script (B-MOTION-1, -12, B-PRESS-3, -4)', () => {
  afterEach(() => vi.useRealTimers())
  it('a duration never passes the ceiling and is 0 under reduced motion', () => {
    expect(motionMs(1000, false)).toBe(MOTION_CEILING)
    expect(motionMs(120, false)).toBe(120)
    expect(motionMs(120, true)).toBe(0)
  })
  it('a navigation waits 150 ms for its press; at once under reduced motion; it can be cancelled', () => {
    vi.useFakeTimers()
    const go = vi.fn()
    afterPress(go, 150, false)
    vi.advanceTimersByTime(149)
    expect(go).not.toHaveBeenCalled()
    vi.advanceTimersByTime(1)
    expect(go).toHaveBeenCalledOnce()
    const now = vi.fn()
    afterPress(now, 150, true)
    expect(now).toHaveBeenCalledOnce()
    const never = vi.fn()
    afterPress(never, 150, false)()
    vi.advanceTimersByTime(200)
    expect(never).not.toHaveBeenCalled()
  })
  it('a quick press stays visible 80 ms; a long one leaves at once', () => {
    expect(holdLeft(1000, 1020)).toBe(60)
    expect(holdLeft(1000, 1200)).toBe(0)
  })
})
