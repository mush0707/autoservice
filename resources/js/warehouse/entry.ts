/**
 * The entry window's and the price window's logic (E1, E2 — D-AS-3): the price as typed, whether it is needed, changed or
 * wrong (B-STOCK-21, B-PRICE-3), and the result line before a save (B-STOCK-12). Pure — the windows draw it.
 */
import { fromMilli, toMilli } from './logic'

/** Where a part lies, as `lookup/parts` and the part's page give it. */
export interface PartPlace { cell_id: number | null; description_id: number | null; quantity: string }

export const MAX_PRICE = 2_000_000_000

/** A typed price in whole drams: «12 500», «12500 ֏», «12,500» → 12500; empty → null; anything else → 'invalid'. */
export function parsePrice(text: string): number | null | 'invalid' {
  const s = text.replace(/[\s  ,֏]/g, '')
  if (s === '') return null
  if (!/^\d+$/.test(s)) return 'invalid'
  const n = Number(s)
  return n > MAX_PRICE ? 'invalid' : n
}

export type EntryPriceError = 'required' | 'invalid' | null

export interface EntryPrice {
  /** What the field shows on open: the current price, or empty for a new part or a price of 0. */
  start: string
  /** The person must type it: a new part, or a part at 0 — and the person may set prices. */
  required: boolean
}

/** B-STOCK-21: the entry's price field on open. */
export function entryPrice(current: number | null, isNew: boolean): EntryPrice {
  const none = isNew || !current
  return { start: none ? '' : String(current), required: none }
}

/** B-STOCK-21: the typed price's error, its change (to send and to say), or nothing. `current` 0 for a new part. */
export function entryPriceCheck(typed: string, current: number, required: boolean): { error: EntryPriceError; value: number | null; changed: boolean } {
  const v = parsePrice(typed)
  if (v === 'invalid') return { error: 'invalid', value: null, changed: false }
  if (v === null) return { error: required ? 'required' : null, value: null, changed: false }
  return { error: null, value: v, changed: v !== current }
}

/** B-PRICE-3: why «Պահպանել» is off in the price window, or null when it may save. */
export function priceSaveBlock(typed: string, current: number): 'empty' | 'invalid' | 'same' | null {
  const v = parsePrice(typed)
  if (v === null) return 'empty'
  if (v === 'invalid') return 'invalid'
  return v === current ? 'same' : null
}

export type ResultLine =
  | { kind: 'already'; code: string; have: string; will: string }
  | { kind: 'newPlace'; code: string }
  | { kind: 'newDesc' }
  | null

/**
 * B-STOCK-12, Q2 (a): what the entry will do to the place — the cell's quantity now and after (the typed quantity is added),
 * a new place for this part, or a new description joining the library. Nothing until a part and a place are there.
 */
export function resultLine(
  places: PartPlace[] | null,
  place: { mode: 'cell' | 'desc'; cell: { id: number; code: string } | null; desc: string; descNew?: boolean },
  quantity: string,
): ResultLine {
  if (place.mode === 'desc') return place.desc && place.descNew ? { kind: 'newDesc' } : null
  if (!place.cell || places === null) return null
  const here = places.find((p) => p.cell_id === place.cell!.id)
  if (!here) return { kind: 'newPlace', code: place.cell.code }
  const add = toMilli(quantity) ?? 0
  return { kind: 'already', code: place.cell.code, have: here.quantity, will: fromMilli((toMilli(here.quantity) ?? 0) + add) }
}
