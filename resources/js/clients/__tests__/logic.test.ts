import { describe, expect, it } from 'vitest'
import {
  carPayload,
  carTitle,
  clientPayload,
  emptyCar,
  fmtWhole,
  leftOut,
  lineState,
  missingLines,
  nextStep,
  ownersOf,
  phoneIndexOf,
  purchaseItems,
  vinCount,
  wholeOf,
  woSteps,
  WO_TONE,
  type ClientDraft,
} from '../logic'
import type { WoHistory, WoPart } from '../types'

const part = (o: Partial<WoPart>): WoPart => ({
  id: 1,
  status: 'requested',
  part: { id: 9, name_hy: 'Յուղ', name_en: 'Oil', oem_code: 'X-1', unit: 'լ' },
  quantity: '5',
  issued: '0',
  missing: '0',
  order: null,
  price: 5500,
  amount: 0,
  ...o,
})

describe('a work order (AS-022)', () => {
  it('each status has its own tone, the word goes with it (B-WORK-4, B-BADGE-2)', () => {
    expect(WO_TONE).toEqual({ accepted: 'gray', in_work: 'blue', ready: 'purple', handed_over: 'green', cancelled: 'red' })
  })

  it('the main button takes one step at a time and stops at «Հանձնված» / «Չեղարկված» (B-WORK-9)', () => {
    expect(['accepted', 'in_work', 'ready', 'handed_over', 'cancelled'].map((s) => nextStep(s as never))).toEqual(['in_work', 'ready', 'handed_over', null, null])
  })

  it('the steps line: who and when under each step passed; the current one is the status, a cancelled order\'s the step it reached', () => {
    const h: WoHistory[] = [
      { id: 1, from: null, to: 'accepted', who: 'Նարեկ', at: '08.12.2026 09:40' },
      { id: 2, from: 'accepted', to: 'in_work', who: 'Նարեկ', at: '08.12.2026 10:15' },
    ]
    const s = woSteps(h, 'in_work')
    expect(s.map((x) => [x.key, x.who, x.when, x.current])).toEqual([
      ['accepted', 'Նարեկ', '08.12.2026 09:40', false],
      ['in_work', 'Նարեկ', '08.12.2026 10:15', true],
      ['ready', null, null, false],
      ['handed_over', null, null, false],
    ])
    const c = woSteps([...h, { id: 3, from: 'in_work', to: 'cancelled', who: 'Նարեկ', at: '08.12.2026 11:00' }], 'cancelled')
    expect(c.find((x) => x.current)?.key).toBe('in_work')
    expect(c.some((x) => x.key === ('cancelled' as never))).toBe(false)
  })

  it('a part line\'s state: waiting, issued in full / in part / «Չկա», ordered, left at the handover, back on the shelf', () => {
    expect(lineState(part({}), 'in_work')).toBe('waiting')
    expect(lineState(part({}), 'handed_over')).toBe('dropped')
    expect(lineState(part({ status: 'answered', issued: '5' }), 'in_work')).toBe('given')
    expect(lineState(part({ status: 'answered', issued: '3', missing: '2' }), 'in_work')).toBe('part')
    expect(lineState(part({ status: 'answered', issued: '0', missing: '5' }), 'in_work')).toBe('none')
    expect(lineState(part({ status: 'answered', issued: '3', missing: '2', order: { id: 7, number: 'P-0007' } }), 'in_work')).toBe('ordered')
    expect(lineState(part({ status: 'answered', issued: '3', missing: '2' }), 'cancelled')).toBe('back')
  })

  it('«Պատվիրել պակասը» counts the lines answered in part, not ordered, while open (B-EXIT-11)', () => {
    const parts = [part({ id: 1, status: 'answered', issued: '3', missing: '2' }), part({ id: 2, status: 'answered', issued: '0', missing: '1', order: { id: 7, number: 'P-0007' } }), part({ id: 3 })]
    expect(missingLines(parts, 'in_work').map((p) => p.id)).toEqual([1])
    expect(missingLines(parts, 'handed_over')).toEqual([])
  })

  it('what is left out of the bill: a waiting request, a line issued in part (B-WORK-11)', () => {
    const out = leftOut([part({ id: 1 }), part({ id: 2, status: 'answered', issued: '3', missing: '2' }), part({ id: 3, status: 'answered', issued: '5' })], 'in_work')
    expect(out.map((x) => [x.kind, x.part.id])).toEqual([['waiting', 1], ['part', 2]])
  })
})

describe('numbers and the client\'s form (AS-022)', () => {
  it('a whole number typed with spaces; shown with thin thousands', () => {
    expect([wholeOf('48 200'), wholeOf(''), wholeOf('12a'), wholeOf(null)]).toEqual([48200, null, 12, null])
    expect([fmtWhole(48200), fmtWhole(0), fmtWhole(null)]).toEqual(['48 200', '0', '—'])
  })

  it('a car\'s title and its VIN counter (B-CAR-2)', () => {
    expect(carTitle({ make: 'Changan', model: 'CS55 Plus' })).toBe('Changan CS55 Plus')
    expect(carTitle({ make: null, model: 'S07' })).toBe('S07')
    expect(vinCount('LS5A3-DKE8 NA123456')).toBe(17)
  })

  it('the car as the server reads it: empty as null, numbers whole', () => {
    expect(carPayload({ ...emptyCar(), model_id: '4', year: '2022', mileage: '48 200', plate: ' 35 OO 123 ' })).toEqual({ model_id: 4, year: 2022, plate: '35 OO 123', vin: null, mileage: 48200, note: null })
  })

  const draft = (o: Partial<ClientDraft>): ClientDraft => ({ kind: 'person', name: ' Արամ ', tax_number: '02345678', email: '', note: '', phones: ['091 123456', '', '010 555120'], withCar: false, car: emptyCar(), ...o })

  it('the client as the server reads it: a person\'s ՀՎՀՀ not sent, empty phones left out, the car only when asked (B-CLIENT-3, -4, -7)', () => {
    expect(clientPayload(draft({}))).toEqual({ kind: 'person', name: 'Արամ', email: null, note: null, phones: [{ phone: '091 123456' }, { phone: '010 555120' }] })
    expect(clientPayload(draft({ kind: 'company' })).tax_number).toBe('02345678')
    expect(clientPayload(draft({ phones: [''] })).phones).toEqual([{ phone: '' }])
    expect(clientPayload(draft({ withCar: true })).car).toEqual({ model_id: null, year: null, plate: null, vin: null, mileage: null, note: null })
    expect('car' in clientPayload(draft({ withCar: true }), false)).toBe(false)
  })

  it('a refusal on `phones.N.phone` lands on the phone typed there, the empty ones skipped', () => {
    const d = draft({})
    expect([phoneIndexOf(d, 0), phoneIndexOf(d, 1)]).toEqual([0, 2])
  })
})

describe('the client\'s purchases and the car\'s owners (AS-022)', () => {
  it('sales and returns in one list, newest first (B-CLIENT-10)', () => {
    const items = purchaseItems({
      sales: [
        { id: 1, number: 'S-0038', total: 9000, at: '27.11.2026 12:40', who: 'Գոռ', work_order: null },
        { id: 2, number: 'S-0042', total: 29000, at: '11.12.2026 17:10', who: 'Նարեկ', work_order: { id: 14, number: 'T-0014' } },
      ],
      returns: [{ id: 1, number: 'R-0001', total: 4500, at: '29.11.2026 11:05', who: 'Գոռ', note: null, sale: { id: 1, number: 'S-0038' } }],
    })
    expect(items.map((x) => [x.number, x.kind, x.source, x.sale])).toEqual([
      ['S-0042', 'sale', 'T-0014', null],
      ['R-0001', 'return', null, 'S-0038'],
      ['S-0038', 'sale', null, null],
    ])
    // AS-023: a row opens its sale's window — a return its own sale's
    expect(items.map((x) => x.saleId)).toEqual([2, 1, 1])
    expect(purchaseItems(null)).toEqual([])
  })

  it('the owner now since the last change, the past ones with their periods (B-CAR-6)', () => {
    const owners = ownersOf({ id: 4, name: 'Գագիկ' }, [{ id: 1, from: { id: 8, name: 'Սամվել' }, to: { id: 4, name: 'Գագիկ' }, who: 'Նարեկ', at: '20.11.2026 10:00' }])
    expect(owners).toEqual([
      { id: 4, name: 'Գագիկ', since: '20.11.2026', until: null, now: true, who: 'Նարեկ' },
      { id: 8, name: 'Սամվել', since: null, until: '20.11.2026', now: false, who: null },
    ])
    expect(ownersOf({ id: 1, name: 'Արամ' }, [])).toEqual([{ id: 1, name: 'Արամ', since: null, until: null, now: true, who: null }])
  })
})
