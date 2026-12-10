import { describe, expect, it } from 'vitest'
import { filterLabel, toggleValue } from '../logic/filter'
import { moveChoice } from '../logic/segmented'
import { stockLevel } from '../logic/stock'
import { formatMoney } from '../logic/money'
import { deviceOf } from '../logic/device'

describe('filterLabel (PX-20)', () => {
  it('reads the name with nothing chosen', () => {
    expect(filterLabel('Ակտիվություն', [])).toEqual({ text: 'Ակտիվություն', more: null, on: false, aria: 'Ակտիվություն' })
  })
  it('reads the one chosen value in place of the name', () => {
    expect(filterLabel('Ակտիվություն', ['Այս շաբաթ'])).toEqual({ text: 'Այս շաբաթ', more: null, on: true, aria: 'Ակտիվություն · Այս շաբաթ' })
  })
  it('reads the first value + «+N» with several', () => {
    const l = filterLabel('Արտադրող', ['Bosch', 'Mann', 'TRW'])
    expect([l.text, l.more, l.on]).toEqual(['Bosch', '+2', true])
    expect(l.aria).toBe('Արտադրող · Bosch, Mann, TRW')
  })
  it('toggleValue keeps the options order', () => {
    expect(toggleValue(['c'], 'a', ['a', 'b', 'c'])).toEqual(['a', 'c'])
    expect(toggleValue(['a', 'c'], 'a', ['a', 'b', 'c'])).toEqual(['c'])
  })
})

describe('moveChoice (PX-22 keyboard)', () => {
  const opts = [{ value: 'a' }, { value: 'b', disabled: true }, { value: 'c' }, { value: 'd' }]
  it('moves right and left, skipping disabled, wrapping around', () => {
    expect(moveChoice(opts, 'a', 'ArrowRight')).toBe('c')
    expect(moveChoice(opts, 'd', 'ArrowRight')).toBe('a')
    expect(moveChoice(opts, 'a', 'ArrowLeft')).toBe('d')
    expect(moveChoice(opts, 'c', 'ArrowLeft')).toBe('a')
  })
  it('Home / End jump; other keys do nothing', () => {
    expect(moveChoice(opts, 'c', 'Home')).toBe('a')
    expect(moveChoice(opts, 'a', 'End')).toBe('d')
    expect(moveChoice(opts, 'a', 'Enter')).toBeNull()
  })
})

describe('stock, money, device', () => {
  it('stockLevel: none at 0, low at or under the minimum, otherwise in', () => {
    expect([stockLevel(0, 4), stockLevel(4, 4), stockLevel(5, 4), stockLevel(3), stockLevel(-1)]).toEqual(['none', 'low', 'in', 'in', 'none'])
  })
  it('formatMoney groups thousands and writes ֏', () => {
    expect(formatMoney(1250000)).toBe('1 250 000 ֏')
    expect(formatMoney(-18500)).toBe('−18 500 ֏')
    expect(formatMoney('99.5', 2)).toBe('99,50 ֏')
    expect(formatMoney(null)).toBe('')
  })
  it('deviceOf (PX-23) splits at 600 and 1100', () => {
    expect([deviceOf(1440), deviceOf(1100), deviceOf(1099), deviceOf(768), deviceOf(600), deviceOf(599), deviceOf(390)]).toEqual([
      'desktop',
      'desktop',
      'tablet',
      'tablet',
      'tablet',
      'phone',
      'phone',
    ])
  })
})
