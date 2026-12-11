import { afterEach, describe, expect, it } from 'vitest'
import { nextTick } from 'vue'
import TSteps from '../TSteps.vue'
import TFileDrop from '../TFileDrop.vue'
import TTooltip from '../TTooltip.vue'
import TButton from '../TButton.vue'
import TBadge from '../TBadge.vue'
import TFilterDropdown from '../TFilterDropdown.vue'
import { mountKit } from '@/test/helpers'

afterEach(() => {
  document.body.innerHTML = ''
})

describe('TSteps (B-ORDER-3, B-INVOICE-9)', () => {
  it('marks the current step, shows who and when under the passed ones, and goes down on a phone', () => {
    const w = mountKit(TSteps, {
      props: {
        label: 'Ընթացք',
        vertical: true,
        steps: [
          { key: 'a', label: 'Սևագիր', who: 'Արամ', when: '01.12.2026 10:00' },
          { key: 'b', label: 'Սպասման մեջ', current: true, who: 'Արամ', when: '02.12.2026 11:00' },
          { key: 'c', label: 'Ակտիվ' },
        ],
      },
    })
    const items = w.findAll('li.step-item')
    expect(items).toHaveLength(3)
    expect(items[1]!.classes()).toContain('active')
    expect(items[1]!.attributes('aria-current')).toBe('step')
    expect(items[0]!.text()).toContain('01.12.2026 10:00')
    expect(items[2]!.text()).toBe('Ակտիվ')
    expect(w.find('ul').classes()).toContain('steps-vertical')
  })
})

describe('TFileDrop (B-FILE-1…6)', () => {
  const file = new File(['x'.repeat(2048)], 'PO_261210.xlsx')

  it('a chosen file becomes its row with its size; ✕ empties it; a pick is announced', async () => {
    const w = mountKit(TFileDrop, { props: { text: 'xlsx կամ pdf', modelValue: null, 'onUpdate:modelValue': (v: File | null) => w.setProps({ modelValue: v }) } })
    expect(w.find('.tb-file-drop').exists()).toBe(true)
    expect(w.text()).toContain('Ընտրել ֆայլ')
    const input = w.find('input[type=file]')
    Object.defineProperty(input.element, 'files', { value: [file], configurable: true })
    await input.trigger('change')
    expect(w.emitted('picked')?.[0]).toEqual([file])
    await nextTick()
    expect(w.find('.tb-file-row').text()).toContain('PO_261210.xlsx')
    expect(w.find('.tb-file-row').text()).toContain('2 KB')
    await w.find('.tb-file-row button').trigger('click')
    expect(w.emitted('update:modelValue')?.at(-1)).toEqual([null])
  })

  it('a drop takes the first file; a dragged file tints the area; an error stands under it', async () => {
    const w = mountKit(TFileDrop, { props: { text: 'xls', block: true, error: 'Ֆայլը մեծ է' } })
    const area = w.find('.tb-file-drop')
    expect(area.classes()).toContain('is-block')
    await area.trigger('dragover')
    expect(area.classes()).toContain('is-over')
    await area.trigger('drop', { dataTransfer: { files: [file] } })
    expect(w.emitted('picked')?.[0]).toEqual([file])
    expect(w.find('.invalid-feedback').text()).toBe('Ֆայլը մեծ է')
  })
})

describe('TTooltip (B-HOVER-4, B-ORDER-6)', () => {
  it('describes its control; a touch press shows it, a second hides it; a mouse leaves it to the hover', async () => {
    const w = mountKit(TTooltip, { props: { text: 'Չեղարկել չի կարելի', focusable: true }, })
    const host = w.find('.tb-tip-host')
    const tip = w.find('[role=tooltip]')
    expect(host.attributes('aria-describedby')).toBe(tip.attributes('id'))
    expect(host.attributes('tabindex')).toBe('0')
    await host.trigger('pointerup', { pointerType: 'touch' })
    expect(host.classes()).toContain('is-open')
    await host.trigger('pointerup', { pointerType: 'touch' })
    expect(host.classes()).not.toContain('is-open')
    await host.trigger('pointerup', { pointerType: 'mouse' })
    expect(host.classes()).not.toContain('is-open')
  })
})

describe('the orders’ small growth (B-REMAIN-1, B-ORDER-1)', () => {
  it('«attention» is outlined in orange; «cyan» is a badge tone', () => {
    expect(mountKit(TButton, { props: { variant: 'attention' } }).classes()).toContain('btn-outline-orange')
    expect(mountKit(TBadge, { props: { tone: 'cyan' } }).classes()).toContain('bg-cyan-lt')
  })
})

describe('a state option drawn as its badge (B-FILTER-35)', () => {
  it('the dropdown shows the option’s tone and its count', async () => {
    const w = mountKit(TFilterDropdown, { props: { name: 'Կարգավիճակ', options: [{ value: 'at_customs', label: 'Մաքսայինում', tone: 'cyan', count: 3 }, { value: 'x', label: 'Plain' }] } })
    await w.find('button').trigger('click')
    const opts = w.findAll('[role=option]')
    expect(opts[0]!.find('.badge.bg-cyan-lt').text()).toBe('Մաքսայինում')
    expect(opts[0]!.text()).toContain('3')
    expect(opts[1]!.find('.badge').exists()).toBe(false)
  })
})
