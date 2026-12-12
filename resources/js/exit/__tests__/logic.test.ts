import { describe, expect, it } from 'vitest'
import { answerState, dramsOf, feedKey, handoverBill, initialMissPicks, lineAmount, missPayload, prefillAnswer, returnState, saleHref, writeOffNo } from '../logic'
import type { WoPart } from '@/clients/types'
import type { ExPlace } from '../types'

const places: ExPlace[] = [
  { stock_id: 1, place: 'A-01-01', unplaced: false, quantity: '1', free: '1' },
  { stock_id: 2, place: 'A-02-01', unplaced: false, quantity: '3', free: '3' },
]
const part = (o: Partial<WoPart>): WoPart => ({
  id: 1, status: 'answered', part: { id: 9, name_hy: 'Յուղ', name_en: 'Oil', oem_code: 'X', unit: 'լ' }, quantity: '5', issued: '3', missing: '2', order: null, price: 4000, amount: 12000, ...o,
})

describe('W2 — the answer (B-EXIT-5, -6)', () => {
  it('prefills from the fullest place first, never above what is free', () => {
    expect(prefillAnswer(places, '2')).toEqual({ 2: '2', 1: '0' })
    expect(prefillAnswer(places, '5')).toEqual({ 2: '3', 1: '1' })
  })
  it('sums the picks, names a place above its free quantity, a fraction of a whole unit, the rest missing', () => {
    const s = answerState({ 1: '2', 2: '1' }, places, '5', 'հատ')
    expect([s.sum, s.missing, s.over, s.aboveAsked]).toEqual([3000, 2000, [1], false])
    expect(s.picks).toEqual([{ stock_id: 1, quantity: '2' }, { stock_id: 2, quantity: '1' }])
    expect(answerState({ 2: '1.5' }, places, '2', 'հատ').fraction).toEqual([2])
    expect(answerState({ 2: '1.5' }, places, '2', 'լ').fraction).toEqual([])
    expect(answerState({ 2: '3' }, places, '2', 'լ').aboveAsked).toBe(true)
    // «Չկա»: nothing picked — all missing, nothing sent
    expect(answerState({}, places, '2', 'լ')).toMatchObject({ sum: 0, missing: 2000, picks: [] })
  })
})

describe('W3 / W4 — amounts and returns (B-SALE-2, B-RETURN-1)', () => {
  it('rounds a line half up to a dram; reads typed drams', () => {
    expect(lineAmount('0.5', 3001)).toBe(1501)
    expect(lineAmount('2', 18000)).toBe(36000)
    expect(dramsOf('12 500 ֏')).toBe(12500)
    expect(dramsOf('')).toBeNull()
  })
  it('a return counts the lines above 0 at the sale price, naming the ones above what may come back', () => {
    const lines = [
      { id: 1, price: 4000, returnable: '2', part: { unit: 'լ' } },
      { id: 2, price: 18000, returnable: '1', part: { unit: 'հատ' } },
    ]
    const r = returnState(lines, { 1: { quantity: '1', broken: true }, 2: { quantity: '2', broken: false } })
    expect(r.total).toBe(4000 + 36000)
    expect(r.over).toEqual([2])
    expect(r.payload).toEqual([{ sale_line_id: 1, quantity: '1', broken: true }, { sale_line_id: 2, quantity: '2', broken: false }])
    expect(returnState(lines, { 2: { quantity: '0.5', broken: false } }).fraction).toEqual([2])
    expect(returnState(lines, {}).payload).toEqual([])
  })
})

describe('S5, S6 — the handover and the missing (B-EXIT-8, -10, -11)', () => {
  it('the bill: the works, the issued lines; an unanswered request and an ordered missing named apart', () => {
    const parts = [part({}), part({ id: 2, status: 'requested', issued: '0', missing: '0', amount: 0 }), part({ id: 3, order: { id: 7, number: 'P-0007' } })]
    const b = handoverBill(parts, [{ price: 8000 }, { price: 2000 }])
    expect([b.worksSum, b.partsSum, b.total]).toEqual([10000, 24000, 34000])
    expect(b.unanswered.map((p) => p.id)).toEqual([2])
    expect(b.ordered.map((p) => p.id)).toEqual([3])
  })
  it('the missing are picked with their quantity; a zero or a fraction of a whole unit is held back', () => {
    const lines = [part({}), part({ id: 2, part: { id: 8, name_hy: 'Կոճղակ', name_en: null, oem_code: 'Y', unit: 'հատ' }, missing: '1' })]
    const picks = initialMissPicks(lines)
    expect(picks).toEqual({ 1: { on: true, quantity: '2' }, 2: { on: true, quantity: '1' } })
    expect(missPayload(lines, picks)).toEqual({ lines: [{ line_id: 1, quantity: '2' }, { line_id: 2, quantity: '1' }], bad: [] })
    expect(missPayload(lines, { ...picks, 2: { on: true, quantity: '0.5' } }).bad).toEqual([2])
    expect(missPayload(lines, { ...picks, 1: { on: false, quantity: '2' } }).lines).toEqual([{ line_id: 2, quantity: '1' }])
  })
})

describe('the rows', () => {
  it('names a write-off, keys a feed row, links a sale', () => {
    expect(writeOffNo(3)).toBe('D-0003')
    expect(writeOffNo(12345)).toBe('D-12345')
    expect(feedKey({ kind: 'return', id: 4 } as never)).toBe('return-4')
    expect(saleHref(42)).toBe('/warehouse/exit?tab=sales&sale=42')
  })
})
