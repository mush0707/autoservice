/** AS-001's review: the cases its findings named (review.md), so they stay fixed. */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { nextTick, reactive } from 'vue'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'
import { defineComponent, h } from 'vue'
import { focusables, popLayer, pushLayer, resetLayers } from '../layers'
import { mountKit } from '@/test/helpers'
import TFilterBar from '../TFilterBar.vue'
import type { FilterDef } from '../logic/query'

const page = reactive({ url: '/warehouse/parts?tab=places', component: 'Parts', props: {} })
const calls = vi.hoisted(() => ({ get: [] as { url: string; opts: Record<string, unknown> }[], before: [] as ((e: unknown) => unknown)[], visit: [] as string[] }))
vi.mock('@inertiajs/vue3', async (orig) => ({
  ...(await orig<typeof import('@inertiajs/vue3')>()),
  usePage: () => page,
  router: {
    get: (url: string, _d: unknown, opts: Record<string, unknown>) => calls.get.push({ url, opts }),
    visit: (url: string) => calls.visit.push(String(url)),
    on: (_n: string, cb: (e: unknown) => unknown) => {
      calls.before.push(cb)
      return () => {}
    },
  },
}))

const defs: FilterDef[] = [
  { key: 'section', label: 'Բաժին', options: [{ value: '4', label: 'Արգելակներ' }] },
  { key: 'place', label: 'Տեղ', multiple: true, options: ['31', '32', '33'].map((v) => ({ value: v, label: `A-${v}` })) },
]

beforeEach(() => {
  calls.get.length = 0
  calls.before.length = 0
  calls.visit.length = 0
  page.url = '/warehouse/parts?tab=places'
})
afterEach(() => {
  resetLayers()
  vi.unstubAllGlobals()
  document.body.innerHTML = ''
})

function inSetup<T>(fn: () => T): T {
  let out!: T
  mount(defineComponent({ setup: () => ((out = fn()), () => h('div')) }), { global: { plugins: [createPinia()] } })
  return out
}

describe('useListQuery (review #3, #7)', () => {
  it('a filter pressed while a search is on its way keeps the search; the page’s own parameters stay', async () => {
    const { useListQuery } = await import('../useListQuery')
    const q = inSetup(() => useListQuery(() => defs))
    q.search.value = 'կոճղակ'
    expect(calls.get[0]).toMatchObject({ url: '/warehouse/parts?tab=places&q=%D5%AF%D5%B8%D5%B3%D5%B2%D5%A1%D5%AF', opts: { replace: true, preserveState: true } })
    q.values.value = { section: ['4'], place: [] }
    expect(calls.get[1]!.url).toContain('q=')
    expect(calls.get[1]!.url).toContain('section=4')
    expect(calls.get[1]!.url).toContain('tab=places')
    expect(calls.get[1]!.opts.replace).toBe(false)
  })
})

describe('useUnsavedGuard (review #8, #9)', () => {
  it('a prefetch never asks; after release() a visit is not held until the form is dirty again', async () => {
    setActivePinia(createPinia())
    const { useUnsavedGuard } = await import('../useUnsavedGuard')
    const { ref } = await import('vue')
    const dirty = ref(true)
    const g = inSetup(() => useUnsavedGuard(dirty))
    const before = calls.before[0]!
    const ev = (visit: Record<string, unknown>) => ({ detail: { visit: { method: 'get', url: new URL('http://x/warehouse'), ...visit } }, preventDefault: vi.fn() })
    const pre = ev({ prefetch: true })
    expect(before(pre)).toBeUndefined()
    expect(pre.preventDefault).not.toHaveBeenCalled()
    const leave = ev({})
    expect(before(leave)).toBe(false)
    g.release()
    const after = ev({})
    expect(before(after)).toBeUndefined()
    dirty.value = false
    await nextTick()
    dirty.value = true
    await nextTick()
    expect(before(ev({}))).toBe(false)
  })
})

describe('the chips’ focus (review #4)', () => {
  it('after a chip’s ✕ the focus goes to the next chip, chosen by its key', async () => {
    vi.stubGlobal('matchMedia', (q: string) => ({ matches: false, media: q, addEventListener() {}, removeEventListener() {} }))
    const w = mountKit(TFilterBar, { props: { filters: defs, label: 'x', values: { place: ['31', '32', '33'] } } })
    await w.findAll('.tb-chip-x')[0]!.trigger('click')
    await w.setProps({ values: { place: ['32', '33'] } })
    await flushPromises()
    expect((document.activeElement as HTMLElement).closest('.tb-chip')?.getAttribute('data-chip')).toBe('place:32')
    w.unmount()
  })
})

describe('the Tab trap with a popover open in a window (review #2)', () => {
  it('Tab stays in the window, not in the popover; a hidden-less list keeps every control', () => {
    const win = document.createElement('div')
    win.innerHTML = '<button id="a">a</button><input id="b"><button id="c">c</button>'
    document.body.append(win)
    pushLayer('modal', () => {}, () => win)
    const pop = pushLayer('popover', () => {}, () => win.querySelector<HTMLElement>('#b'))
    ;(win.querySelector('#c') as HTMLElement).focus()
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', cancelable: true }))
    expect(document.activeElement?.id).toBe('a')
    expect(focusables(win).map((e) => e.id)).toEqual(['a', 'b', 'c'])
    popLayer(pop)
  })
})

describe('the toasts’ pause (review #19)', () => {
  it('hover holds a toast; leaving gives it its time back (at least 1 s)', async () => {
    vi.useFakeTimers()
    setActivePinia(createPinia())
    const { useToasts } = await import('@/stores/toasts')
    const t = useToasts()
    const id = t.show('success', 'Պահպանված է')
    vi.advanceTimersByTime(3500)
    t.pause(id)
    vi.advanceTimersByTime(10000)
    expect(t.items).toHaveLength(1)
    t.resume(id)
    vi.advanceTimersByTime(999)
    expect(t.items).toHaveLength(1)
    vi.advanceTimersByTime(1)
    expect(t.items).toHaveLength(0)
    vi.useRealTimers()
  })
})
