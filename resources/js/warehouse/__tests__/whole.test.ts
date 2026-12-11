/**
 * D-AS-16 (AS-010): a quantity in «հատ» / «հավաքածու» is a whole number — the helper (`countsWhole`, `fitsUnit`,
 * `qtyError`'s `whole`), the kit's `v-digits` (B-FIELD-8) and the stepper that uses them (B-STOCK-25, -13).
 */
import { describe, expect, it, vi } from 'vitest'
import { nextTick, reactive } from 'vue'
import { mountKit } from '@/test/helpers'
import { notDigits } from '@/ui'
import { countsWhole, fitsUnit, qtyError, WHOLE_UNITS } from '../logic'
import QtyStepper from '../QtyStepper.vue'

const page = reactive({ props: { auth: { user: { permissions: [] as string[] } }, flash: null } })
vi.mock('@inertiajs/vue3', async (orig) => ({ ...(await orig<typeof import('@inertiajs/vue3')>()), usePage: () => page }))

describe('the whole units (D-AS-16, B-STOCK-10)', () => {
  it('are «հատ» and «հավաքածու», as the server says', () => {
    expect(WHOLE_UNITS).toEqual(['հատ', 'հավաքածու'])
    expect(countsWhole('հատ')).toBe(true)
    expect(countsWhole('հավաքածու')).toBe(true)
    for (const u of ['լ', 'կգ', 'մ', '', null, undefined]) expect(countsWhole(u)).toBe(false)
  })

  it('take a whole number only; լ, կգ, մ keep three decimals', () => {
    expect(fitsUnit('2', 'հատ')).toBe(true)
    expect(fitsUnit('2.000', 'հատ')).toBe(true)
    expect(fitsUnit('1.5', 'հատ')).toBe(false)
    expect(fitsUnit('0,5', 'հավաքածու')).toBe(false)
    expect(fitsUnit('0.001', 'հատ')).toBe(false)
    expect(fitsUnit('1.5', 'լ')).toBe(true)
    expect(fitsUnit('0.125', 'կգ')).toBe(true)
    expect(fitsUnit('', 'հատ')).toBe(true) // empty is another check's word
  })

  it('qtyError says `whole` before the other checks, only with the unit given', () => {
    expect(qtyError('add', '1.5', 0, 'հատ')).toBe('whole')
    expect(qtyError('add', '1.5', 0, 'լ')).toBeNull()
    expect(qtyError('add', '1.5')).toBeNull() // no unit: as before
    expect(qtyError('set', '2.5', 2000, 'հավաքածու')).toBe('whole')
    expect(qtyError('set', '2', 2000, 'հատ')).toBe('same')
    expect(qtyError('move', '0.5', 3000, 'հատ')).toBe('whole')
    expect(qtyError('move', '4', 3000, 'հատ')).toBe('tooMuch')
    expect(qtyError('add', 'x', 0, 'հատ')).toBe('invalid')
  })
})

describe('v-digits (B-FIELD-8)', () => {
  it('refuses anything but digits in what an input event would insert', () => {
    expect(notDigits('5')).toBe(false)
    expect(notDigits('125')).toBe(false)
    expect(notDigits(null)).toBe(false) // a delete
    expect(notDigits('')).toBe(false)
    for (const d of ['.', ',', '-', '+', 'e', '1.5', ' ']) expect(notDigits(d)).toBe(true)
  })
})

const before = (el: Element, data: string | null) => {
  const e = new InputEvent('beforeinput', { data, inputType: 'insertText', bubbles: true, cancelable: true })
  el.dispatchEvent(e)
  return e.defaultPrevented
}

describe('the stepper of a whole unit (B-STOCK-25)', () => {
  it('in «հատ»: the numeric keyboard, no point or comma typed or pasted, digits pass', () => {
    const w = mountKit(QtyStepper, { props: { modelValue: '1', unit: 'հատ', label: 'Քանակ' } })
    const input = w.find('input').element
    expect(input.getAttribute('inputmode')).toBe('numeric')
    expect(before(input, '.')).toBe(true)
    expect(before(input, ',')).toBe(true)
    expect(before(input, '1.5')).toBe(true) // a paste
    expect(before(input, '5')).toBe(false)
    expect(before(input, null)).toBe(false)
    // a drop or a paste whose text is in dataTransfer, `data` null
    const drop = new InputEvent('beforeinput', { data: null, inputType: 'insertFromDrop', bubbles: true, cancelable: true })
    Object.defineProperty(drop, 'dataTransfer', { value: { getData: () => '2.5' } }) // jsdom has no DataTransfer
    input.dispatchEvent(drop)
    expect(drop.defaultPrevented).toBe(true)
    w.unmount()
  })

  it('in «լ»: the decimal keyboard and the point pass', () => {
    const w = mountKit(QtyStepper, { props: { modelValue: '1', unit: 'լ', label: 'Քանակ' } })
    const input = w.find('input').element
    expect(input.getAttribute('inputmode')).toBe('decimal')
    expect(before(input, '.')).toBe(false)
    w.unmount()
  })

  it('a fraction that is there anyway (the part switched) is said under the field in the server’s words', async () => {
    const w = mountKit(QtyStepper, { props: { modelValue: '1.5', unit: 'լ', label: 'Քանակ' } })
    expect(w.find('.invalid-feedback').exists()).toBe(false)
    await w.setProps({ unit: 'հատ' })
    await nextTick()
    expect(w.find('.invalid-feedback').text()).toBe('Քանակը պետք է ամբողջ թիվ լինի (հատ)')
    expect(w.find('input').attributes('aria-invalid')).toBe('true')
    // the parent's own error wins (the server's, a «too much»)
    await w.setProps({ error: 'Հասանելի է միայն 1 հատ' })
    expect(w.find('.invalid-feedback').text()).toBe('Հասանելի է միայն 1 հատ')
    // a set (հավաքածու) is counted the same way
    await w.setProps({ error: undefined, unit: 'հավաքածու' })
    expect(w.find('.invalid-feedback').text()).toBe('Քանակը պետք է ամբողջ թիվ լինի (հավաքածու)')
    w.unmount()
  })

  it('a refused point is said under the field until the field is left (B-FIELD-8: «15» never silent)', async () => {
    const w = mountKit(QtyStepper, { props: { modelValue: '1', unit: 'հատ', label: 'Քանակ', hint: 'Կլինի 3 հատ' } })
    const input = w.find('input')
    expect(w.find('.form-hint').text()).toBe('Կլինի 3 հատ')
    before(input.element, '.')
    await nextTick()
    expect(w.find('[role=status]').text()).toBe('Քանակը պետք է ամբողջ թիվ լինի (հատ)')
    expect(w.find('.form-hint').text()).toBe('Քանակը պետք է ամբողջ թիվ լինի (հատ)')
    expect(w.find('.invalid-feedback').exists()).toBe(false) // a note, not an error: «15» is a valid number
    await input.trigger('blur')
    expect(w.find('[role=status]').text()).toBe('') // the live region stays, emptied
    expect(w.find('.form-hint').text()).toBe('Կլինի 3 հատ')
    w.unmount()
  })

  it('switching to a unit with decimals switches the refusal off', async () => {
    const w = mountKit(QtyStepper, { props: { modelValue: '1', unit: 'հատ', label: 'Քանակ' } })
    await w.setProps({ unit: 'կգ' })
    expect(before(w.find('input').element, '.')).toBe(false)
    w.unmount()
  })
})
