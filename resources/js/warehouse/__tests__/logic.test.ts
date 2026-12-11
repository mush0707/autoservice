import { describe, expect, it } from 'vitest'
import {
  cellHome,
  cellsPlan,
  codesText,
  findCells,
  fmtQty,
  fromMilli,
  matchedOther,
  normCode,
  occupancy,
  kindsOrder,
  qtyError,
  reorder,
  splitHit,
  step,
  stockState,
  toMilli,
  yearsText,
} from '../logic'
import type { TreeRow } from '../types'

const cell = (id: number, full: string, parts = 0) => ({ id, code: full.split('-')[2]!, full_code: full, is_active: true, parts, quantity: String(parts) })
const tree: TreeRow[] = [
  {
    id: 1, code: 'A', name: 'Մաշվող', is_active: true, parts: 3,
    racks: [
      { id: 10, code: '03', name: 'Կոճղակներ', is_active: true, parts: 3, cells: [cell(100, 'A-03-11', 1), cell(101, 'A-03-12', 2), cell(102, 'A-03-13')] },
      { id: 11, code: '04', name: null, is_active: true, parts: 0, cells: [cell(110, 'A-04-12')] },
    ],
  },
  { id: 2, code: 'B', name: null, is_active: true, parts: 0, racks: [] },
]

describe('quantities (thousandths, never floats — CLAUDE.md rule 4)', () => {
  it('reads and writes the server’s text', () => {
    expect(toMilli('4')).toBe(4000)
    expect(toMilli('1.5')).toBe(1500)
    expect(toMilli('0,25')).toBe(250)
    expect(toMilli('.5')).toBe(500)
    expect(toMilli('abc')).toBeNull()
    expect(toMilli('1.2345')).toBeNull()
    expect(toMilli('')).toBeNull()
    expect(fromMilli(2500)).toBe('2.5')
    expect(fromMilli(3000)).toBe('3')
  })
  it('shows thousands with a thin gap and no trailing zeros', () => {
    expect(fmtQty('1250')).toBe('1 250')
    expect(fmtQty('4.500')).toBe('4.5')
    expect(fmtQty(null)).toBe('0')
  })
})

describe('the stock windows’ checks (B-STOCK-10, -11, -13)', () => {
  it('add needs more than 0', () => {
    expect(qtyError('add', '0')).toBe('positive')
    expect(qtyError('add', '2')).toBeNull()
    expect(qtyError('add', 'x')).toBe('invalid')
  })
  it('set allows 0 and refuses the same number', () => {
    expect(qtyError('set', '0', 4000)).toBeNull()
    expect(qtyError('set', '4', 4000)).toBe('same')
    expect(qtyError('set', '6', 4000)).toBeNull()
  })
  it('move is above 0 and never more than the place holds', () => {
    expect(qtyError('move', '5', 4000)).toBe('tooMuch')
    expect(qtyError('move', '4', 4000)).toBeNull()
    expect(qtyError('move', '0', 4000)).toBe('positive')
  })
  it('the stepper moves by 1 of any unit and stops at its floor', () => {
    expect(step('1', -1)).toBe('1')
    expect(step('2.5', 1)).toBe('3.5')
    expect(step('3', -1, 0)).toBe('2')
    expect(step('0.5', -1)).toBe('0.5')
    expect(step('1.5', -1)).toBe('1')
  })
})

describe('the search’s highlight (C2, A8)', () => {
  it('ignores case, spaces and dashes, keeps the code as written', () => {
    expect(normCode('SA-350 1080')).toBe('sa3501080')
    expect(splitHit('SA-3501080', 'sa 350')).toEqual(['', 'SA-350', '1080'])
    expect(splitHit('SA-3501080', '01080')).toEqual(['SA-35', '01080', ''])
    expect(splitHit('SA-3501080', 'zz')).toEqual(['SA-3501080', '', ''])
  })
  it('names the other code the search matched, not the OEM one', () => {
    expect(matchedOther(['SA-1', 'TRW GDB 7891'], 'SA-1', 'gdb7891')).toBe('TRW GDB 7891')
    expect(matchedOther(['SA-1', 'TRW GDB 7891'], 'SA-1', 'sa1')).toBeNull()
    expect(matchedOther(['SA-1'], 'SA-1', '')).toBeNull()
  })
  it('finds cells by a part of the full code', () => {
    const hits = findCells(tree, '03-12')
    expect(hits.map((h) => h.full)).toEqual(['A-03-12'])
    expect(hits[0]!.hit).toEqual(['A-', '03-12', ''])
    expect(findCells(tree, '12').map((h) => h.full)).toEqual(['A-03-12', 'A-04-12'])
    expect(findCells(tree, 'a0312')[0]!.rackId).toBe(10)
    expect(findCells(tree, '')).toEqual([])
  })
  it('knows a cell’s rack and row', () => {
    expect(cellHome(tree, 110)?.rack.code).toBe('04')
    expect(cellHome(tree, 999)).toBeNull()
  })
})

describe('the places (B-PLACES-12, A5, B-GENERATOR-*)', () => {
  it('counts the busy cells and their parts before the press', () => {
    expect(occupancy(tree[0]!.racks)).toEqual({ cells: 2, parts: 3, codes: ['A-03-11', 'A-03-12'] })
    expect(occupancy([])).toEqual({ cells: 0, parts: 0, codes: [] })
  })
  it('plans a run of cells, the existing ones named', () => {
    const p = cellsPlan('A-03', ['11', '12', '13'], '10', '14')
    expect(p.fresh).toEqual(['A-03-10', 'A-03-14'])
    expect(p.existing).toEqual(['A-03-11', 'A-03-12', 'A-03-13'])
    expect(p.codes[0]).toEqual({ code: '10', full: 'A-03-10', exists: false })
    expect(cellsPlan('A-03', [], '1', '2').fresh).toEqual(['A-03-01', 'A-03-02'])
  })
  it('refuses a reversed, a broken or a too long run', () => {
    expect(cellsPlan('A-03', [], '5', '1').error).toBe('range')
    expect(cellsPlan('A-03', [], 'a', '3').error).toBe('range')
    expect(cellsPlan('A-03', [], '1', '201').error).toBe('many')
    expect(cellsPlan('A-03', [], '1', '200').fresh).toHaveLength(200)
  })
  it('writes a long run of codes short', () => {
    expect(codesText(['A-1', 'A-2'])).toBe('A-1, A-2')
    expect(codesText(['A-1', 'A-2', 'A-3', 'A-4'])).toBe('A-1 … A-4')
  })
})

describe('small words', () => {
  it('reads the stock state with its words (B-PARTS-9)', () => {
    expect(stockState('0', true)).toBe('none')
    expect(stockState('2', true)).toBe('low')
    expect(stockState('9', false)).toBe('ok')
    expect(stockState('9', false, true)).toBe('archived')
  })
  it('writes a model’s years', () => {
    expect(yearsText(2022, null)).toBe('2022–')
    expect(yearsText(2018, 2022)).toBe('2018–2022')
    expect(yearsText(null, null)).toBe('—')
  })
  it('sends the kinds’ order only when it moved, with every kind (C1)', () => {
    expect(kindsOrder([{ id: 2 }, { id: 1 }, { id: 3 }], [1, 2, 3])).toEqual([2, 1, 3])
    expect(kindsOrder([{ id: 1 }, { id: 2 }, { id: 9 }], [1, 2, 9])).toBeNull()
    expect(kindsOrder([{ id: 9 }, { id: 1 }, { id: 2 }], [1, 2, 9])).toEqual([9, 1, 2])
    expect(kindsOrder([{ id: null }, { id: 1 }], [1])).toBeNull()
  })
  it('reorders a list (C1’s kinds)', () => {
    expect(reorder(['a', 'b', 'c'], 2, 0)).toEqual(['c', 'a', 'b'])
    expect(reorder(['a', 'b'], 0, 5)).toEqual(['a', 'b'])
  })
})
