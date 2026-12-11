import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { nextTick, ref } from 'vue'
import { flushPromises } from '@vue/test-utils'
import { useAutocomplete, type AcItem } from '../logic/autocomplete'
import TAutocomplete from '../TAutocomplete.vue'
import { mountKit } from '@/test/helpers'

const ITEMS: AcItem[] = ['Autoplus', 'Autodoc', 'Motorline', 'Emex'].map((x) => ({ value: x, label: x }))
const find = (q: string) => ITEMS.filter((i) => i.label.toLowerCase().includes(q.toLowerCase()))

beforeEach(() => vi.useFakeTimers())
afterEach(() => vi.useRealTimers())

describe('useAutocomplete', () => {
  it('debounces: typing fast calls the source once with the last text', async () => {
    const source = vi.fn(async (q: string) => find(q))
    const ac = useAutocomplete({ source, canCreate: ref(false), debounceMs: 200 })
    ac.search('a')
    ac.search('au')
    ac.search('aut')
    expect(ac.loading.value).toBe(true)
    await vi.advanceTimersByTimeAsync(199)
    expect(source).not.toHaveBeenCalled()
    await vi.advanceTimersByTimeAsync(1)
    await flushPromises()
    expect(source).toHaveBeenCalledTimes(1)
    expect(source.mock.calls[0]![0]).toBe('aut')
    expect(ac.items.value.map((i) => i.label)).toEqual(['Autoplus', 'Autodoc'])
    expect(ac.cursor.value).toBe(0)
  })

  it('drops a stale answer that arrives after a newer one', async () => {
    const resolvers: Record<string, (v: AcItem[]) => void> = {}
    const source = (q: string) => new Promise<AcItem[]>((r) => (resolvers[q] = r))
    const ac = useAutocomplete({ source, canCreate: ref(false), debounceMs: 0 })
    ac.search('auto')
    await vi.advanceTimersByTimeAsync(0)
    ac.search('emex')
    await vi.advanceTimersByTimeAsync(0)
    resolvers.emex!(find('emex'))
    await flushPromises()
    resolvers.auto!(find('auto'))
    await flushPromises()
    expect(ac.items.value.map((i) => i.label)).toEqual(['Emex'])
    expect(ac.loading.value).toBe(false)
  })

  it('offers the create row only when the text is not an exact match, and the cursor walks onto it', async () => {
    const ac = useAutocomplete({ source: async (q) => find(q), canCreate: ref(true), debounceMs: 0 })
    ac.search('Auto')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    expect(ac.createRow.value).toBe(true)
    expect(ac.rowCount.value).toBe(3)
    ac.move(1)
    ac.move(1)
    expect(ac.current()).toEqual({ kind: 'create', label: 'Auto' })
    ac.move(1)
    expect(ac.current()).toEqual({ kind: 'item', item: ITEMS[0] })
    ac.move(-1)
    expect(ac.current()).toMatchObject({ kind: 'create' })

    ac.search('emex')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    expect(ac.createRow.value).toBe(false)
  })

  it('B-AUTO-12: the cursor starts on the first item that can be picked', async () => {
    const off: AcItem[] = [{ value: 'a', label: 'Autoplus', disabled: 'Կոդ չկա' }, { value: 'b', label: 'Autodoc' }]
    const ac = useAutocomplete({ source: async () => off, canCreate: ref(false), debounceMs: 0 })
    ac.search('auto')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    expect(ac.cursor.value).toBe(1)
    ac.move(1)
    // the cursor still reaches it, so its reason is read
    expect(ac.current()).toEqual({ kind: 'item', item: off[0] })
  })

  it('B-AUTO-12: when nothing found can be picked, the cursor starts on the create row', async () => {
    const off: AcItem[] = [{ value: 'a', label: 'Autoplus', disabled: 'Կոդ չկա', action: 'Տալ կոդ' }]
    const ac = useAutocomplete({ source: async () => off, canCreate: ref(true), debounceMs: 0 })
    ac.search('auto')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    expect(ac.current()).toEqual({ kind: 'create', label: 'auto' })
  })

  it('a failing source shows the error, not a stale list', async () => {
    const ac = useAutocomplete({ source: async () => Promise.reject(new Error('x')), canCreate: ref(true), debounceMs: 0 })
    ac.search('a')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    expect(ac.error.value).toBe(true)
    expect(ac.items.value).toEqual([])
    expect(ac.current()).toBeNull()
  })
})

describe('TAutocomplete', () => {
  it('↓ and Enter pick an item; Escape closes', async () => {
    const w = mountKit(TAutocomplete, { props: { source: async (q: string) => find(q), debounceMs: 0, label: 'Supplier' } })
    const input = w.get('input')
    await input.setValue('mo')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    expect(w.findAll('[role="option"]').map((o) => o.text())).toEqual(['Motorline'])
    await input.trigger('keydown', { key: 'Enter' })
    expect(w.emitted('update:modelValue')![0]).toEqual([{ value: 'Motorline', label: 'Motorline' }])
    await nextTick()
    expect(w.find('[role="listbox"]').exists()).toBe(false)
    w.unmount()
  })

  it('the create row says «+ Ավելացնել նոր «…»» and emits create', async () => {
    const w = mountKit(TAutocomplete, { props: { source: async (q: string) => find(q), debounceMs: 0, canCreate: true } })
    const input = w.get('input')
    await input.setValue('Nairi Parts')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    const create = w.get('.tb-create')
    expect(create.text()).toBe('+ Ավելացնել նոր «Nairi Parts»')
    await input.trigger('keydown', { key: 'ArrowDown' })
    await input.trigger('keydown', { key: 'ArrowUp' })
    await input.trigger('keydown', { key: 'Enter' })
    expect(w.emitted('create')![0]).toEqual(['Nairi Parts'])
    w.unmount()
  })

  it('B-AUTO-11: `createLabel` names the create row by the thing it makes', async () => {
    const w = mountKit(TAutocomplete, {
      props: { source: async (q: string) => find(q), debounceMs: 0, canCreate: true, createLabel: (q: string) => `+ Նոր պահեստամաս «${q}»` },
    })
    await w.get('input').setValue('Յուղի ֆիլտր')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    expect(w.get('.tb-create').text()).toBe('+ Նոր պահեստամաս «Յուղի ֆիլտր»')
    w.unmount()
  })

  it('B-AUTO-12: an item that cannot be picked is greyed with its reason; a press runs its action, never picks it', async () => {
    const items: AcItem[] = [
      { value: '1', label: 'Կոճղակ', hint: '—', disabled: 'Կոդ չկա', action: 'Տալ կոդ' },
      { value: '2', label: 'Կափարիչ', disabled: 'Կոդ չկա' },
    ]
    const w = mountKit(TAutocomplete, { props: { source: async () => items, debounceMs: 0 } })
    const input = w.get('input')
    await input.setValue('կ')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    const rows = w.findAll('[role="option"]')
    expect(rows[0]!.classes()).toContain('tb-ac-off')
    expect(rows[0]!.attributes('aria-disabled')).toBe('true')
    expect(rows[0]!.text()).toContain('Կոդ չկա')
    expect(rows[0]!.text()).toContain('Տալ կոդ')
    await rows[1]!.trigger('click')
    expect(w.emitted('update:modelValue')).toBeUndefined()
    expect(w.emitted('action')).toBeUndefined()
    await input.trigger('keydown', { key: 'Enter' })
    expect(w.emitted('update:modelValue')).toBeUndefined()
    expect(w.emitted('action')![0]).toEqual([items[0]])
    w.unmount()
  })
})

describe('B-AUTO-2: an empty field (D-AS-27, AS-015)', () => {
  const latest = ITEMS.slice(0, 3)
  const source = async (q: string) => (q ? find(q) : latest)

  it('opens on focus with what an empty field offers, under the heading; no create row, no «Ոչինչ չի գտնվել»', async () => {
    const w = mountKit(TAutocomplete, { props: { source, debounceMs: 0, canCreate: true, emptyHeading: 'Վերջինները' } })
    await w.get('input').trigger('focus')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    expect(w.get('.dropdown-header').text()).toBe('Վերջինները')
    expect(w.get('[role="listbox"]').attributes('aria-label')).toBe('Վերջինները')
    expect(w.findAll('[role="option"]').map((o) => o.text())).toEqual(['Autoplus', 'Autodoc', 'Motorline'])
    expect(w.find('.tb-create').exists()).toBe(false)
    expect(w.text()).not.toContain('Ոչինչ չի գտնվել')
    w.unmount()
  })

  it('typing searches as before: the heading goes, «Ոչինչ չի գտնվել» only after a typed query found nothing', async () => {
    const w = mountKit(TAutocomplete, { props: { source, debounceMs: 0, emptyHeading: 'Վերջինները' } })
    const input = w.get('input')
    await input.setValue('mo')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    expect(w.find('.dropdown-header').exists()).toBe(false)
    expect(w.findAll('[role="option"]').map((o) => o.text())).toEqual(['Motorline'])
    await input.setValue('zzz')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    expect(w.text()).toContain('Ոչինչ չի գտնվել')
    w.unmount()
  })

  it('an empty field with nothing to offer draws no list, and Escape is left to the window', async () => {
    const w = mountKit(TAutocomplete, { props: { source: async () => [], debounceMs: 0, emptyHeading: 'Վերջինները' } })
    const input = w.get('input')
    await input.trigger('focus')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    expect(w.find('[role="listbox"]').exists()).toBe(false)
    expect(input.attributes('aria-expanded')).toBe('false')
    const esc = new KeyboardEvent('keydown', { key: 'Escape', cancelable: true })
    input.element.dispatchEvent(esc)
    expect(esc.defaultPrevented).toBe(false)
    w.unmount()
  })

  it('the first answer of an empty field is awaited unseen: no «Բեռնվում է» flash', async () => {
    const w = mountKit(TAutocomplete, { props: { source, debounceMs: 200, emptyHeading: 'Վերջինները' } })
    await w.get('input').trigger('focus')
    expect(w.find('[role="listbox"]').exists()).toBe(false)
    await vi.advanceTimersByTimeAsync(200)
    await flushPromises()
    expect(w.findAll('[role="option"]')).toHaveLength(3)
    w.unmount()
  })

  it('Enter typed before the answer (a scanner) picks nothing — never a row of the latest', async () => {
    const w = mountKit(TAutocomplete, { props: { source, debounceMs: 200, emptyHeading: 'Վերջինները' } })
    const input = w.get('input')
    await input.trigger('focus')
    await vi.advanceTimersByTimeAsync(200)
    await flushPromises()
    await input.setValue('emex')
    await input.trigger('keydown', { key: 'Enter' })
    expect(w.emitted('update:modelValue')).toBeUndefined()
    w.unmount()
  })

  it('under `minChars`, a chosen item\'s text cleared and an outside press: the chosen label comes back', async () => {
    const w = mountKit(TAutocomplete, { props: { source, debounceMs: 0, minChars: 1, modelValue: ITEMS[3] } })
    const input = w.get('input')
    await input.setValue('')
    await nextTick()
    document.body.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }))
    await nextTick()
    expect((input.element as HTMLInputElement).value).toBe('Emex')
    w.unmount()
  })

  it('the logic: nothing found is said for a typed query only; under `minChars` nothing is said', async () => {
    const ac = useAutocomplete({ source: async () => [], canCreate: ref(false), debounceMs: 0, minChars: 2 })
    ac.search('')
    expect(ac.shown.value).toBe(false)
    ac.search('a')
    expect(ac.nothingFound.value).toBe(false)
    expect(ac.shown.value).toBe(false)
    ac.search('ab')
    await vi.advanceTimersByTimeAsync(0)
    await flushPromises()
    expect(ac.nothingFound.value).toBe(true)
    expect(ac.offered.value).toBe(false)
  })
})
