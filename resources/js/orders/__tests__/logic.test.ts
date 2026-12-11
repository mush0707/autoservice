import { describe, expect, it } from 'vitest'
import {
  damagedPayload,
  damagedProblem,
  diffText,
  fileSize,
  fmtMoney,
  initialPicks,
  invoiceStep,
  invoiceSteps,
  linesSummary,
  orderActions,
  orderSteps,
  orderedOf,
  pickedSummary,
  previewGroups,
  previewStats,
  receiveSummary,
  remainingSuppliers,
  STATUS_TONE,
} from '../logic'
import type { OrderStatus, Preview, RemainingLine } from '../types'

const part = (id: number) => ({ id, name_hy: `P${id}`, name_en: null, oem_code: `C-${id}`, unit: 'հատ' })

describe('the status → actions map (B-ORDER-2, -5, -6)', () => {
  const keys = (s: OrderStatus) => orderActions(s, true).map((a) => `${a.key}${a.disabled ? ':off' : ''}:${a.variant}`)

  it('a draft edits, sends to waiting (main) and cancels', () => {
    expect(keys('draft')).toEqual(['cancel:danger', 'edit:secondary', 'toWaiting:main'])
  })
  it('a waiting order edits, activates (main) and cancels', () => {
    expect(keys('waiting')).toEqual(['cancel:danger', 'edit:secondary', 'activate:main'])
  })
  it('an active order is read-only: only its cancel', () => {
    expect(keys('active')).toEqual(['cancel:danger'])
  })
  it('once in an invoice the cancel stays in view, disabled (D-AS-13 Q1)', () => {
    expect(keys('pickup')).toEqual(['cancel:off:danger'])
    expect(keys('at_customs')).toEqual(['cancel:off:danger'])
  })
  it('received and cancelled have none, and nothing without orders.manage', () => {
    expect(keys('received')).toEqual([])
    expect(keys('cancelled')).toEqual([])
    expect(orderActions('draft', false)).toEqual([])
  })
  it('one main action at most per status (B-BASE-6)', () => {
    for (const s of Object.keys(STATUS_TONE) as OrderStatus[]) {
      expect(orderActions(s, true).filter((a) => a.variant === 'main').length).toBeLessThanOrEqual(1)
    }
  })
  it('every status has its own tone (B-ORDER-1)', () => {
    expect(new Set(Object.values(STATUS_TONE)).size).toBe(7)
    expect(STATUS_TONE.at_customs).toBe('cyan')
  })
})

describe('the steps line (B-ORDER-3, B-INVOICE-9)', () => {
  const h = (to: OrderStatus, at: string) => ({ to, who: 'Արամ', at })

  it('marks the passed steps with who and when, the current one, the rest empty', () => {
    const s = orderSteps([h('draft', '01'), h('waiting', '02'), h('active', '03')], 'active')
    expect(s.map((x) => [x.status, x.done, x.current, x.at])).toEqual([
      ['draft', true, false, '01'],
      ['waiting', true, false, '02'],
      ['active', false, true, '03'],
      ['pickup', false, false, null],
      ['at_customs', false, false, null],
      ['received', false, false, null],
    ])
  })
  it('a cancelled order stays on the step it was cancelled from', () => {
    const s = orderSteps([h('draft', '01'), h('waiting', '02'), h('cancelled', '03')], 'cancelled')
    expect(s.find((x) => x.current)?.status).toBe('waiting')
  })
  it('a step passed twice shows its first time', () => {
    const s = orderSteps([h('draft', '01'), h('draft', '09')], 'draft')
    expect(s[0]!.at).toBe('01')
  })
  it('the invoice: three steps and the one its status allows, with its key', () => {
    const s = invoiceSteps([h('pickup', '01'), h('at_customs', '02')], 'at_customs')
    expect(s.map((x) => [x.status, x.current, x.at])).toEqual([['pickup', false, '01'], ['at_customs', true, '02'], ['received', false, null]])
    expect(invoiceStep('pickup')).toEqual({ key: 'customs', permission: 'orders.manage' })
    expect(invoiceStep('at_customs')).toEqual({ key: 'receive', permission: 'orders.receive' })
    expect(invoiceStep('received')).toBeNull()
  })
})

describe('money and numbers', () => {
  it('formats minor units in the currency, integers only', () => {
    expect(fmtMoney(126004, 'USD')).toBe('1 260.04 USD')
    expect(fmtMoney(5400, 'USD', false)).toBe('54.00')
    expect(fmtMoney(1500, 'JPY')).toBe('1 500 JPY')
    expect(fmtMoney(-5, 'USD')).toBe('−0.05 USD')
    expect(fmtMoney(null, 'USD')).toBe('—')
  })
  it('a difference reads signed and says whether it is off', () => {
    expect(diffText('140', '150')).toEqual({ text: '−10', off: true })
    expect(diffText('25', '25')).toEqual({ text: '0', off: false })
    expect(diffText('2.5', '2')).toEqual({ text: '+0.5', off: true })
  })
  it('the form foot sums the lines in thousandths', () => {
    expect(linesSummary([{ quantity: '2.5' }, { quantity: '10' }])).toEqual({ lines: 2, units: 12500 })
  })
  it('a file size as the design writes it', () => {
    expect(fileSize(24 * 1024)).toBe('24 KB')
    expect(fileSize(3 * 1024 * 1024)).toBe('3.0 MB')
    expect(fileSize(0)).toBe('')
  })
})

describe('the preview grouped by order (B-INVOICE-3, -4)', () => {
  const preview: Preview = {
    file_name: 'DPL 261120MS09167ED-AIR.xls',
    number: '261120MS09167ED',
    number_taken: false,
    supplier: { id: 1, name: 'MOBITECH' },
    currency: 'USD',
    orders: [
      {
        id: 7, number: 'P-0007', supplier_order_no: '261120MS09167ED', moves: true, amount: 1060150,
        rows: [],
        lines: [{ id: 1, part: part(302), ordered: '150', in_file: '140' }],
      },
      { id: 8, number: 'P-0008', supplier_order_no: 'X', moves: false, amount: 0, rows: [], lines: [] },
    ],
    ignored: [],
    totals: { rows: 3, ignored: 2, quantity: '190', amount: 1060150, currency: 'USD' },
  }
  it('counts only the orders that move and the rows that count', () => {
    expect(previewStats(preview)).toEqual({ orders: 1, taken: 3, ignored: 2, amount: 1060150, quantity: '190' })
  })
  it('a row finds its line’s ordered quantity by the part', () => {
    expect(orderedOf(preview.orders[0]!, 302)).toBe('150')
    expect(orderedOf(preview.orders[0]!, 999)).toBeNull()
    expect(orderedOf(preview.orders[0]!, null)).toBeNull()
  })
})

describe('the damaged and the receive summary (B-INVOICE-6, -7)', () => {
  it('empty is 0; above the row, negative or beyond three decimals is refused', () => {
    expect(damagedProblem('', '5')).toBeNull()
    expect(damagedProblem('5', '5')).toBeNull()
    expect(damagedProblem('6', '5')).toBe('over')
    expect(damagedProblem('-1', '5')).toBe('invalid')
    expect(damagedProblem('0.0001', '5')).toBe('invalid')
    expect(damagedProblem('a', '5')).toBe('invalid')
    // D-AS-16: a fraction of a part counted whole; litres keep their decimals
    expect(damagedProblem('1.5', '5', 'հատ')).toBe('whole')
    expect(damagedProblem('1.5', '5', 'հավաքածու')).toBe('whole')
    expect(damagedProblem('1.5', '5', 'լ')).toBeNull()
    expect(damagedProblem('2', '5', 'հատ')).toBeNull()
  })
  it('sums the good and the damaged of the counted rows; the ignored count nowhere', () => {
    const rows = [
      { id: 1, quantity: '140', is_ignored: false },
      { id: 2, quantity: '25', is_ignored: false },
      { id: 3, quantity: '9', is_ignored: true },
    ]
    expect(receiveSummary(rows, { 1: '2', 2: '' })).toEqual({ good: 163000, bad: 2000, problems: 0 })
    expect(receiveSummary(rows, { 1: '200' })).toEqual({ good: 165000, bad: 0, problems: 1 })
  })
  it('sends only the rows with a damaged quantity above 0', () => {
    expect(damagedPayload({ 1: '2', 2: '0', 3: '', 4: '1.50' })).toEqual({ 1: '2', 4: '1.5' })
  })
})

describe('the remaining, picked within one supplier (B-REMAIN-4…6)', () => {
  const line = (id: number, supplier: number | null, remaining: string): RemainingLine => ({
    id,
    order: { id: id * 10, number: `P-${id}`, status: 'pickup' },
    supplier: supplier ? { id: supplier, name: supplier === 1 ? 'MOBITECH' : 'Chongqing' } : null,
    part: part(id),
    ordered: '10',
    confirmed: '8',
    remaining,
  })
  const lines = [line(1, 1, '2'), line(2, 1, '1'), line(3, 2, '5'), line(4, null, '1')]

  it('names each supplier with its count, by name', () => {
    expect(remainingSuppliers(lines)).toEqual([
      { id: 2, name: 'Chongqing', count: 1 },
      { id: 1, name: 'MOBITECH', count: 2 },
    ])
  })
  it('a pick proposes the remaining quantity and starts off', () => {
    expect(initialPicks(lines.slice(0, 1))).toEqual({ 1: { on: false, quantity: '2' } })
  })
  it('sums the picked lines and refuses a quantity that is not above 0', () => {
    const litres = [lines[0]!, { ...lines[1]!, part: { ...lines[1]!.part, unit: 'լ' } }]
    const picks = { ...initialPicks(lines), 1: { on: true, quantity: '2' }, 2: { on: true, quantity: '1.5' } }
    expect(pickedSummary(litres, picks)).toEqual({ lines: 2, units: 3500, invalid: 0, payload: [{ line_id: 1, quantity: '2' }, { line_id: 2, quantity: '1.5' }] })
    expect(pickedSummary(litres, { ...picks, 2: { on: true, quantity: '0' } }).invalid).toBe(1)
  })
  it('refuses a fraction for a part counted in whole units (D-AS-16)', () => {
    const picks = { ...initialPicks(lines), 1: { on: true, quantity: '1.5' }, 2: { on: true, quantity: '1' } }
    expect(pickedSummary(lines.slice(0, 2), picks)).toEqual({ lines: 2, units: 1000, invalid: 1, payload: [{ line_id: 2, quantity: '1' }] })
  })
})

describe('the preview’s blocks (B-INVOICE-3, -5)', () => {
  const row = (no: number, partId: number | null, order_no: string, ignored: boolean, other: { id: number; number: string; status: OrderStatus } | null = null) => ({
    row_no: no, code: `C-${no}`, description: 'X', quantity: '140', unit_price: 5400, amount: 756000, order_no,
    case_no: null, package_no: null, remark: null, part: partId ? part(partId) : null, old_code: false, is_ignored: ignored,
    reason: ignored ? 'why' : null, other,
  })
  const p: Preview = {
    file_name: 'f.xls', number: 'N', number_taken: false, supplier: { id: 1, name: 'M' }, currency: 'USD',
    orders: [{
      id: 7, number: 'P-0007', supplier_order_no: 'A1', moves: true, amount: 756000,
      rows: [row(2, 302, 'A1', false), row(3, 999, 'A1', true)],
      lines: [{ id: 1, part: part(302), ordered: '150', in_file: '140' }],
    }],
    ignored: [row(4, null, 'ZZ', true), row(5, null, 'ZZ', true), row(6, 302, 'B2', true, { id: 2, number: 'P-0002', status: 'received' })],
    totals: { rows: 1, ignored: 4, quantity: '140', amount: 756000, currency: 'USD' },
  }
  it('a found order’s rows carry the line’s ordered quantity and the difference; its ignored rows carry none', () => {
    const [g] = previewGroups(p)
    expect([g!.key, g!.moves, g!.taken]).toEqual(['o7', true, 1])
    expect(g!.rows.map((r) => [r.ordered, r.diff?.text ?? null])).toEqual([['150', '−10'], [null, null]])
  })
  it('the rows of orders not ours or not active are grouped by ORDER NO, an ours-but-not-active one named', () => {
    const g = previewGroups(p).slice(1)
    expect(g.map((x) => [x.key, x.rows.length, x.other?.number ?? null, x.moves])).toEqual([['nZZ', 2, null, false], ['nB2', 1, 'P-0002', false]])
  })
})
