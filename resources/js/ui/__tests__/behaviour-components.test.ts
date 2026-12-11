import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick, ref } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import TFilterBar from '../TFilterBar.vue'
import TModal from '../TModal.vue'
import TGuardHost from '../TGuardHost.vue'
import { vPress } from '../press'
import { resetLayers } from '../layers'
import { makeI18n, mountKit, TransitionGroupStub } from '@/test/helpers'
import type { FilterDef } from '../logic/query'

const defs: FilterDef[] = [
  { key: 'model', label: 'Մոդել', options: [{ value: '12', label: 'BYD Song Plus' }, { value: '14', label: 'BYD Seal' }] },
  { key: 'section', label: 'Բաժին', options: [{ value: '4', label: 'Արգելակներ' }] },
  { key: 'place', label: 'Տեղ', multiple: true, options: [{ value: '31', label: 'A-03' }, { value: '32', label: 'A-04' }] },
  { key: 'archive', label: 'Արխիվ', default: ['active'], options: [{ value: 'active', label: 'Ակտիվ' }, { value: 'archived', label: 'Արխիվացված' }] },
]

/** Makes the next useMedia calls see a phone (< 600 px) or a desktop. */
function screen(phone: boolean) {
  vi.stubGlobal('matchMedia', (q: string) => ({
    matches: phone ? q.includes('max-width: 599.98px') : false,
    media: q,
    addEventListener: () => {},
    removeEventListener: () => {},
  }))
}

afterEach(() => {
  vi.unstubAllGlobals()
  vi.useRealTimers()
  resetLayers()
  document.body.innerHTML = ''
})

describe('v-press (B-PRESS-1…6)', () => {
  it('a pointer or Enter presses; the class stays at least 80 ms; a disabled control is not pressed', async () => {
    vi.useFakeTimers()
    const w = mount(defineComponent({ directives: { press: vPress }, template: '<button v-press>a</button><button v-press.tint>b</button><button v-press disabled>c</button>' }), { attachTo: document.body })
    const [a, b, c] = w.findAll('button')
    expect(a!.classes()).toContain('tb-press')
    expect(b!.classes()).toContain('tb-press-tint')
    await a!.trigger('pointerdown', { button: 0 })
    expect(a!.classes()).toContain('is-pressed')
    await a!.trigger('pointerup')
    expect(a!.classes()).toContain('is-pressed')
    vi.advanceTimersByTime(80)
    expect(a!.classes()).not.toContain('is-pressed')
    await b!.trigger('keydown', { key: 'Enter' })
    expect(b!.classes()).toContain('is-pressed')
    await c!.trigger('pointerdown', { button: 0 })
    expect(c!.classes()).not.toContain('is-pressed')
    w.unmount()
  })
})

describe('TFilterBar on the web (B-FILTER-1…9)', () => {
  beforeEach(() => screen(false))

  it('three filters inline, the rest under «Այլ ֆիլտրեր»; a chip per value; «Մաքրել ֆիլտրերը» resets the filters only', async () => {
    const w = mountKit(TFilterBar, { props: { filters: defs, label: 'Պահեստամասեր', values: { model: ['12'], place: ['31', '32'] }, search: 'կոճղակ' } })
    expect(w.findAll('.tb-filter')).toHaveLength(4) // 3 inline + «Այլ ֆիլտրեր»
    expect(w.text()).toContain('Այլ ֆիլտրեր')
    expect(w.findAll('.tb-chip').map((c) => c.text())).toEqual(['Մոդել:BYD Song Plus', 'Տեղ:A-03', 'Տեղ:A-04'])
    await w.findAll('.tb-chip-x')[1]!.trigger('click')
    expect(w.emitted('update:values')!.at(-1)![0]).toEqual({ model: ['12'], section: [], place: ['32'], archive: ['active'] })
    await w.setProps({ values: { model: ['12'] } })
    await w.findAll('button').find((b) => b.text() === 'Մաքրել ֆիլտրերը')!.trigger('click')
    expect(w.emitted('update:values')!.at(-1)![0]).toEqual({ model: [], section: [], place: [], archive: ['active'] })
    expect(w.emitted('update:search')).toBeUndefined()
    w.unmount()
  })

  it('no chips and no «Մաքրել» while every filter is at its default', () => {
    const w = mountKit(TFilterBar, { props: { filters: defs, label: 'x', values: { archive: ['active'] } } })
    expect(w.find('.tb-chips').exists()).toBe(false)
    w.unmount()
  })

  it('a tablet keeps two filters inline (B-FILTER-3)', () => {
    vi.stubGlobal('matchMedia', (q: string) => ({ matches: q.includes('min-width: 600px'), media: q, addEventListener() {}, removeEventListener() {} }))
    const w = mountKit(TFilterBar, { props: { filters: defs, label: 'x' } })
    expect(w.findAll('.tb-filter')).toHaveLength(3) // 2 inline + «Այլ ֆիլտրեր»
    w.unmount()
  })

  it('the search waits 300 ms, Enter sends at once (B-SEARCH-4)', async () => {
    vi.useFakeTimers()
    const w = mountKit(TFilterBar, { props: { filters: defs, label: 'x' } })
    const input = w.get('input[type="search"]')
    await input.setValue('A-03')
    expect(w.emitted('update:search')).toBeUndefined()
    vi.advanceTimersByTime(300)
    expect(w.emitted('update:search')![0]).toEqual(['A-03'])
    await input.setValue('A-04')
    await input.trigger('keydown', { key: 'Enter' })
    expect(w.emitted('update:search')!.at(-1)).toEqual(['A-04'])
    w.unmount()
  })
})

describe('TFilterBar on a phone (B-FILTER-17…28)', () => {
  beforeEach(() => screen(true))

  it('a sheet edits a draft; «Կիրառել · N» commits it in one step; ✕ drops it', async () => {
    vi.useFakeTimers()
    const count = vi.fn((d: Record<string, string[]>) => (d.model?.length ? 3 : 10))
    const w = mountKit(TFilterBar, { props: { filters: defs, label: 'x', values: {}, count } })
    expect(w.findAll('.tb-filter')).toHaveLength(1) // only «Ֆիլտրեր»
    await w.get('.tb-filter').trigger('click')
    const sheet = () => document.body.querySelector<HTMLElement>('.tb-sheet')!
    expect(sheet()).not.toBeNull()
    const option = (label: string) => [...sheet().querySelectorAll<HTMLElement>('.tb-sheet-option')].find((b) => b.textContent!.includes(label))!
    option('BYD Seal').click()
    await nextTick()
    expect(w.emitted('update:values')).toBeUndefined() // a draft: nothing applied yet
    vi.advanceTimersByTime(250)
    await Promise.resolve()
    await nextTick()
    const apply = () => [...sheet().querySelectorAll('button')].find((b) => b.textContent!.includes('Կիրառել'))!
    expect(apply().textContent).toContain('Կիրառել · 3')
    apply().click()
    await nextTick()
    expect(w.emitted('update:values')).toHaveLength(1)
    expect(w.emitted('update:values')![0]![0]).toMatchObject({ model: ['14'] })
    // reopen, change, close with ✕: the draft is dropped
    await w.get('.tb-filter').trigger('click')
    await nextTick()
    option('Արգելակներ').click()
    sheet().querySelector<HTMLElement>('.tb-sheet-head button')!.click()
    await nextTick()
    expect(w.emitted('update:values')).toHaveLength(1)
    w.unmount()
  })
})

describe('TModal (B-MODAL-7, -10, B-BASE-9, B-GUARD-2)', () => {
  function host(dirty: boolean) {
    setActivePinia(createPinia())
    const open = ref(true)
    const w = mount(
      defineComponent({
        setup: () => () => [h(TModal, { title: 'Փոխել մնացորդը', open: open.value, dirty, 'onUpdate:open': (v: boolean) => (open.value = v) }, () => 'body'), h(TGuardHost)],
      }),
      { attachTo: document.body, global: { plugins: [makeI18n()], stubs: { TransitionGroup: TransitionGroupStub } } },
    )
    return { w, open }
  }
  const esc = () => document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))

  it('a clean window closes on Escape', async () => {
    const { w, open } = host(false)
    await nextTick()
    esc()
    await nextTick()
    expect(open.value).toBe(false)
    w.unmount()
  })

  it('a dirty window asks the guard first: Escape closes the question only, «Մնալ» keeps the window, «Չպահպանել ու փակել» closes it', async () => {
    const { w, open } = host(true)
    await nextTick()
    esc()
    await nextTick()
    await nextTick()
    expect(document.body.textContent).toContain('Չպահպանված փոփոխություններ')
    esc() // the uppermost layer is the question: it closes alone (= «Մնալ»)
    await nextTick()
    await nextTick()
    expect(open.value).toBe(true)
    expect(document.body.textContent).not.toContain('Չպահպանված փոփոխություններ')
    esc()
    await nextTick()
    await nextTick()
    const leave = [...document.body.querySelectorAll('button')].find((b) => b.textContent === 'Չպահպանել ու փակել')!
    leave.click()
    await flushPromises()
    expect(open.value).toBe(false)
    w.unmount()
  })
})
