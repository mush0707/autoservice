import { describe, expect, it } from 'vitest'
import { entryPrice, entryPriceCheck, parsePrice, priceSaveBlock, resultLine } from '../entry'

describe('the entry and the price window (E1, E2 — D-AS-3)', () => {
  it('reads a typed price as whole drams', () => {
    expect(parsePrice('12 500')).toBe(12500)
    expect(parsePrice('12500 ֏')).toBe(12500)
    expect(parsePrice('12,500')).toBe(12500)
    expect(parsePrice(' 0 ')).toBe(0)
    expect(parsePrice('')).toBeNull()
    expect(parsePrice('12.5')).toBe('invalid')
    expect(parsePrice('-1')).toBe('invalid')
    expect(parsePrice('abc')).toBe('invalid')
    expect(parsePrice('2000000001')).toBe('invalid')
  })

  it('B-STOCK-21: prefills the current price; a new part or a price of 0 starts empty and is required', () => {
    expect(entryPrice(10000, false)).toEqual({ start: '10000', required: false })
    expect(entryPrice(0, false)).toEqual({ start: '', required: true })
    expect(entryPrice(null, true)).toEqual({ start: '', required: true })
  })

  it('B-STOCK-21: says whether the price changed, is missing or wrong', () => {
    expect(entryPriceCheck('10000', 10000, false)).toEqual({ error: null, value: 10000, changed: false })
    expect(entryPriceCheck('12 000', 10000, false)).toEqual({ error: null, value: 12000, changed: true })
    expect(entryPriceCheck('', 0, true)).toEqual({ error: 'required', value: null, changed: false })
    expect(entryPriceCheck('', 10000, false)).toEqual({ error: null, value: null, changed: false })
    expect(entryPriceCheck('0', 0, true)).toEqual({ error: null, value: 0, changed: false })
    expect(entryPriceCheck('1.5', 0, true).error).toBe('invalid')
  })

  it('B-PRICE-3: the save is off for an empty, a wrong or the same price', () => {
    expect(priceSaveBlock('', 100)).toBe('empty')
    expect(priceSaveBlock('x', 100)).toBe('invalid')
    expect(priceSaveBlock('100', 100)).toBe('same')
    expect(priceSaveBlock('1 00', 100)).toBe('same')
    expect(priceSaveBlock('0', 100)).toBeNull()
  })

  it('B-STOCK-12, Q2 (a): the result line adds the quantity to what lies in the cell', () => {
    const places = [{ cell_id: 7, description_id: null, quantity: '3' }]
    const cell = (id: number, code: string) => ({ mode: 'cell' as const, cell: { id, code }, desc: '' })
    expect(resultLine(places, cell(7, 'A-03-12'), '3')).toEqual({ kind: 'already', code: 'A-03-12', have: '3', will: '6' })
    expect(resultLine(places, cell(7, 'A-03-12'), '0.5')).toMatchObject({ will: '3.5' })
    expect(resultLine(places, cell(8, 'A-03-13'), '1')).toEqual({ kind: 'newPlace', code: 'A-03-13' })
    expect(resultLine([], cell(8, 'A-03-13'), '1')).toEqual({ kind: 'newPlace', code: 'A-03-13' })
    expect(resultLine(null, cell(8, 'A-03-13'), '1')).toBeNull()
    expect(resultLine(places, { mode: 'cell', cell: null, desc: '' }, '1')).toBeNull()
    expect(resultLine(places, { mode: 'desc', cell: null, desc: 'Բակ', descNew: true }, '1')).toEqual({ kind: 'newDesc' })
    expect(resultLine(places, { mode: 'desc', cell: null, desc: 'Բակ', descNew: false }, '1')).toBeNull()
  })
})
