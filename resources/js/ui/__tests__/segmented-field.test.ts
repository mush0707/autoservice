/** AS-014 (G-UX-25, D-AS-26): the segmented choice whose chosen option is its value's input, and the (i). */
import { describe, expect, it } from 'vitest'
import { nextTick } from 'vue'
import TSegmentedField from '../TSegmentedField.vue'
import TInfo from '../TInfo.vue'
import { infoShift } from '../logic/info'
import { placeholderFor } from '../logic/segmented'
import { mountKit } from '@/test/helpers'

const opts = [
  { value: 'հատ', label: 'հատ' },
  { value: 'լ', label: 'լ' },
  { value: 'կգ', label: 'կգ', disabled: false },
  { value: 'հավաքածու', label: 'հավաքածու', info: 'Մի քանի մասից…', infoLabel: 'Ի՞նչ է «հավաքածու»-ն' },
]
const mountField = (props: Record<string, unknown> = {}) =>
  mountKit(TSegmentedField, { props: { options: opts, label: 'Միավոր', inputLabel: 'Նվազագույն քանակ', modelValue: 'հատ', value: '', ...props } })

describe('TSegmentedField (B-SEGFIELD-1…6)', () => {
  it('B-SEGFIELD-1: the chosen option holds the input, named and placeheld by the label with the option; the others are labels', () => {
    const w = mountField()
    const inputs = w.findAll('input')
    expect(inputs).toHaveLength(1)
    const input = inputs[0]!
    expect(input.attributes('placeholder')).toBe('Նվազագույն քանակ, հատ')
    expect(input.attributes('aria-label')).toBe('Նվազագույն քանակ, հատ')
    const opt = w.findAll('.tb-segf-opt')
    expect(opt[0]!.find('input').exists()).toBe(true)
    expect(opt[1]!.find('input').exists()).toBe(false)
    expect(w.findAll('[role="radio"]').map((r) => r.attributes('aria-checked'))).toEqual(['true', 'false', 'false', 'false'])
    w.unmount()
  })

  it('B-SEGFIELD-4: choosing another option moves the input there and keeps the typed value', async () => {
    const w = mountField({ value: '5' })
    expect((w.get('input').element as HTMLInputElement).value).toBe('5')
    await w.findAll('[role="radio"]')[1]!.trigger('click')
    expect(w.emitted('update:modelValue')).toEqual([['լ']])
    await w.setProps({ modelValue: 'լ' })
    const opt = w.findAll('.tb-segf-opt')
    expect(opt[0]!.find('input').exists()).toBe(false)
    const input = opt[1]!.get('input')
    expect((input.element as HTMLInputElement).value).toBe('5')
    expect(input.attributes('placeholder')).toBe('Նվազագույն քանակ, լ')
    await nextTick()
    expect(document.activeElement).toBe(input.element) // a press puts the caret in the input (B-SEGFIELD-2)
    await input.setValue('1.5')
    expect(w.emitted('update:value')).toEqual([['1.5']])
    w.unmount()
  })

  it('B-SEGFIELD-2: arrows move the choice and keep the focus on the radio; only the chosen radio is a tab stop; arrows in the input do nothing', async () => {
    const w = mountField()
    const radios = w.findAll('[role="radio"]')
    expect(radios.map((r) => r.attributes('tabindex'))).toEqual(['0', '-1', '-1', '-1'])
    await radios[0]!.trigger('keydown', { key: 'ArrowLeft' })
    expect(w.emitted('update:modelValue')).toEqual([['հավաքածու']])
    await w.setProps({ modelValue: 'հավաքածու' })
    await nextTick()
    expect(document.activeElement).toBe(w.find('[data-value="հավաքածու"]').element)
    await w.get('input').trigger('keydown', { key: 'ArrowRight' })
    expect(w.emitted('update:modelValue')).toHaveLength(1)
    // the radio comes before its input in the DOM: Tab goes from it into the input
    const opt = w.findAll('.tb-segf-opt')[3]!.element
    const [first, second] = [...opt.querySelectorAll('button[role="radio"], input')]
    expect(first!.getAttribute('role')).toBe('radio')
    expect(second!.tagName).toBe('INPUT')
    w.unmount()
  })

  it('B-SEGFIELD-6: a locked choice keeps the input in its option; the other options are disabled and their (i) still opens', async () => {
    const locked = opts.map((o) => ({ ...o, disabled: o.value !== 'հատ' }))
    const w = mountField({ options: locked, value: '2' })
    const radios = w.findAll('[role="radio"]')
    expect(radios.map((r) => r.attributes('disabled') !== undefined)).toEqual([false, true, true, true])
    expect(w.findAll('.tb-segf-opt')[0]!.find('input').attributes('disabled')).toBeUndefined()
    await radios[0]!.trigger('keydown', { key: 'ArrowRight' })
    expect(w.emitted('update:modelValue')).toBeUndefined()
    await w.get('.tb-info-btn').trigger('click')
    expect(w.find('.tb-info-pop').exists()).toBe(true)
    w.unmount()
  })

  it('B-SEGFIELD-5: the error under the whole control, the chosen option marked, the input aria-invalid and described by it', () => {
    const w = mountField({ error: 'Քանակը պետք է ամբողջ թիվ լինի (հատ)', id: 'min' })
    expect(w.get('.invalid-feedback').text()).toBe('Քանակը պետք է ամբողջ թիվ լինի (հատ)')
    expect(w.get('.tb-segf-opt.is-active').classes()).toContain('is-invalid')
    const input = w.get('input')
    expect(input.attributes('aria-invalid')).toBe('true')
    expect(input.attributes('aria-describedby')).toBe('min-err')
    w.unmount()
    const ok = mountField({ hint: 'Միավորը չի փոխվում', id: 'min' })
    expect(ok.get('input').attributes('aria-invalid')).toBeUndefined()
    expect(ok.get('.form-hint').text()).toBe('Միավորը չի փոխվում')
    ok.unmount()
  })

  it('B-FIELD-8: without `digits` (a unit with decimals) a comma lands; switched on with the unit, it is refused', async () => {
    const w = mountField({ modelValue: 'լ' })
    const ev = new InputEvent('beforeinput', { data: ',', cancelable: true, bubbles: true })
    w.get('input').element.dispatchEvent(ev)
    expect(ev.defaultPrevented).toBe(false)
    await w.setProps({ modelValue: 'հատ', digits: true })
    const ev2 = new InputEvent('beforeinput', { data: ',', cancelable: true, bubbles: true })
    w.get('input').element.dispatchEvent(ev2)
    expect(ev2.defaultPrevented).toBe(true)
    w.unmount()
  })

  it('placeholderFor: the name with the option where it fits, else the name alone', () => {
    expect(placeholderFor('Նվազագույն քանակ', 'հատ', 180, 260)).toBe('Նվազագույն քանակ, հատ')
    expect(placeholderFor('Նվազագույն քանակ', 'հավաքածու', 265, 195)).toBe('Նվազագույն քանակ')
    expect(placeholderFor('Նվազագույն քանակ', 'հատ', null, null)).toBe('Նվազագույն քանակ, հատ')
    expect(placeholderFor('Նվազագույն քանակ', null, 10, 100)).toBe('Նվազագույն քանակ')
  })

  it('B-FIELD-8: with `digits` the input refuses a point and says it by a bubbling event', async () => {
    const w = mountField({ digits: true })
    let refused = 0
    w.element.addEventListener('digits-refused', () => refused++)
    const ev = new InputEvent('beforeinput', { data: ',', cancelable: true, bubbles: true })
    w.get('input').element.dispatchEvent(ev)
    expect(ev.defaultPrevented).toBe(true)
    expect(refused).toBe(1)
    w.unmount()
  })
})

describe('TInfo (B-ICON-6)', () => {
  it('a bordered named button; a press opens the description, a second press, Escape and an outside press close it', async () => {
    const w = mountKit(TInfo, { props: { text: 'Մի քանի մասից…', label: 'Ի՞նչ է «հավաքածու»-ն' } })
    const btn = w.get('button')
    expect(btn.attributes('aria-label')).toBe('Ի՞նչ է «հավաքածու»-ն')
    expect(btn.classes()).toContain('btn-quiet') // bordered (B-NEVER-2)
    expect(btn.attributes('aria-expanded')).toBe('false')
    expect(w.find('.tb-info-pop').exists()).toBe(false)

    const live = w.get('[role="status"]')
    expect(live.text()).toBe('')
    await btn.trigger('click')
    const pop = w.get('.tb-info-pop')
    expect(pop.text()).toBe('Մի քանի մասից…')
    expect(btn.attributes('aria-expanded')).toBe('true')
    expect(btn.attributes('aria-controls')).toBe(pop.attributes('id'))
    expect(live.text()).toBe('Մի քանի մասից…') // the toggletip: said as it opens
    await btn.trigger('click')
    expect(w.find('.tb-info-pop').exists()).toBe(false)

    // Escape with the focus inside it: closes, and the focus comes back to the (i)
    await btn.trigger('click')
    const inside = document.createElement('button')
    w.get('.tb-info').element.appendChild(inside)
    inside.focus()
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }))
    await nextTick()
    expect(w.find('.tb-info-pop').exists()).toBe(false)
    expect(document.activeElement).toBe(btn.element)
    inside.remove()

    // the focus leaving it closes it
    const outside = document.createElement('button')
    document.body.appendChild(outside)
    await btn.trigger('click')
    btn.element.dispatchEvent(new FocusEvent('focusout', { bubbles: true, relatedTarget: outside }))
    await nextTick()
    expect(w.find('.tb-info-pop').exists()).toBe(false)
    outside.remove()

    await btn.trigger('click')
    document.body.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }))
    await nextTick()
    expect(w.find('.tb-info-pop').exists()).toBe(false)
    w.unmount()
  })

  it('infoShift: under the button when it fits, else moved just inside the gutter', () => {
    expect(infoShift(20, 288, 390, 16)).toBe(0)
    expect(infoShift(230, 288, 390, 16)).toBe(-144) // 230 - 144 = 86; 86 + 288 = 374 = 390 - 16
    expect(infoShift(4, 288, 390, 16)).toBe(12) // never before the gutter
    expect(infoShift(1000, 288, 1440, 24)).toBe(0)
  })
})
