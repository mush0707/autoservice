import { describe, expect, it } from 'vitest'
import TSegmented from '../TSegmented.vue'
import TFilterDropdown from '../TFilterDropdown.vue'
import { mountKit } from '@/test/helpers'

const opts = [
  { value: 'all', label: 'Բոլորը', count: 23 },
  { value: 'in', label: 'Առկա', count: 15 },
  { value: 'low', label: 'Քիչ', count: 5, disabled: true },
  { value: 'none', label: 'Չկա', count: 3 },
]

describe('TSegmented (PX-22)', () => {
  it('one track with a radio per option, the chosen one checked, counts inside', () => {
    const w = mountKit(TSegmented, { props: { options: opts, label: 'Stock', modelValue: 'in' } })
    expect(w.findAll('.tb-seg')).toHaveLength(1)
    const radios = w.findAll('[role="radio"]')
    expect(radios).toHaveLength(4)
    expect(radios.map((r) => r.attributes('aria-checked'))).toEqual(['false', 'true', 'false', 'false'])
    expect(radios[0]!.text()).toBe('Բոլորը23')
    expect(w.find('.tb-seg-pill').exists()).toBe(true)
    w.unmount()
  })
  it('a press chooses; a disabled option and the chosen one emit nothing', async () => {
    const w = mountKit(TSegmented, { props: { options: opts, label: 'Stock', modelValue: 'in' } })
    const radios = w.findAll('[role="radio"]')
    await radios[1]!.trigger('click')
    await radios[2]!.trigger('click')
    expect(w.emitted('update:modelValue')).toBeUndefined()
    await radios[3]!.trigger('click')
    expect(w.emitted('update:modelValue')).toEqual([['none']])
    w.unmount()
  })
  it('arrows move the choice and skip a disabled option', async () => {
    const w = mountKit(TSegmented, { props: { options: opts, label: 'Stock', modelValue: 'in' } })
    await w.get('[role="radiogroup"]').trigger('keydown', { key: 'ArrowRight' })
    expect(w.emitted('update:modelValue')).toEqual([['none']])
    w.unmount()
  })
})

const brands = [
  { value: 'Bosch', label: 'Bosch' },
  { value: 'Mann', label: 'Mann' },
  { value: 'TRW', label: 'TRW' },
]

describe('TFilterDropdown (PX-20)', () => {
  it('reads its name with nothing chosen, not «on»', () => {
    const w = mountKit(TFilterDropdown, { props: { name: 'Արտադրող', options: brands, modelValue: [] } })
    const chip = w.get('button')
    expect(chip.text()).toBe('Արտադրող')
    expect(chip.classes()).not.toContain('is-on')
    expect(chip.attributes('aria-label')).toBe('Արտադրող')
    w.unmount()
  })
  it('reads the chosen value in place of the name, with the name in aria-label', () => {
    const w = mountKit(TFilterDropdown, { props: { name: 'Արտադրող', options: brands, modelValue: ['Mann'] } })
    const chip = w.get('button')
    expect(chip.text()).toBe('Mann')
    expect(chip.classes()).toContain('is-on')
    expect(chip.attributes('aria-label')).toBe('Արտադրող · Mann')
    w.unmount()
  })
  it('several → the first + «+N», no count badge', () => {
    const w = mountKit(TFilterDropdown, { props: { name: 'Արտադրող', options: brands, modelValue: ['TRW', 'Bosch'], multiple: true } })
    expect(w.get('button').text()).toBe('Bosch+1')
    expect(w.get('.tb-filter-more').text()).toBe('+1')
    w.unmount()
  })
  it('single choice: a pick replaces and closes; pressing the chosen one clears', async () => {
    const w = mountKit(TFilterDropdown, { props: { name: 'Բաժին', options: brands, modelValue: ['Bosch'] } })
    await w.get('button').trigger('click')
    const items = w.findAll('[role="option"]')
    expect(items).toHaveLength(3)
    await items[2]!.trigger('click')
    expect(w.emitted('update:modelValue')![0]).toEqual([['TRW']])
    expect(w.find('[role="listbox"]').exists()).toBe(false)
    await w.setProps({ modelValue: ['TRW'] })
    await w.get('button').trigger('click')
    await w.findAll('[role="option"]')[2]!.trigger('click')
    expect(w.emitted('update:modelValue')![1]).toEqual([[]])
    w.unmount()
  })
  it('multiple: picks toggle in the options order and the list stays open', async () => {
    const w = mountKit(TFilterDropdown, { props: { name: 'Արտադրող', options: brands, modelValue: ['TRW'], multiple: true } })
    await w.get('button').trigger('click')
    await w.findAll('[role="option"]')[0]!.trigger('click')
    expect(w.emitted('update:modelValue')![0]).toEqual([['Bosch', 'TRW']])
    expect(w.find('[role="listbox"]').exists()).toBe(true)
    w.unmount()
  })
})
