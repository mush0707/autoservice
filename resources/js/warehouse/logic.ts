/**
 * The warehouse page's own logic (AS-003), apart from the markup so Vitest reads it alone: quantities as the server sends
 * them (thousandths as text, `App\Warehouse\Quantity::human`), the code match the search highlights (C2, A8 — spaces and
 * dashes ignored), the cells' bulk preview (A5, B-GENERATOR-*), the stock windows' checks (D1–D3, B-STOCK-10) and the
 * counts with their words (B-PLACES-2).
 */
import type { TreeRack, TreeRow } from './types'

/** «4», «1.5», «1 250» — a quantity of the server ('4', '1.5') with thin thousands, never a float's noise. */
export function fmtQty(q: string | number | null | undefined): string {
  if (q === null || q === undefined || q === '') return '0'
  const [int, frac] = String(q).replace(/^\+/, '').split('.')
  const grouped = (int || '0').replace(/\B(?=(\d{3})+(?!\d))/g, ' ')
  const f = (frac ?? '').replace(/0+$/, '')
  return f ? `${grouped}.${f}` : grouped
}

/** A quantity's thousandths (integers, never floats — CLAUDE.md rule 4); null when it is not a quantity. */
export function toMilli(q: string | number | null | undefined): number | null {
  const s = String(q ?? '').trim().replace(',', '.')
  const m = /^\+?(\d*)(?:\.(\d{0,3}))?$/.exec(s)
  if (!m || (m[1] === '' && (m[2] ?? '') === '')) return null
  return Number(m[1] || '0') * 1000 + Number((m[2] ?? '').padEnd(3, '0'))
}

/** Thousandths back to the server's text ('2', '0.5'). */
export function fromMilli(milli: number): string {
  const sign = milli < 0 ? '-' : ''
  const a = Math.abs(milli)
  const int = Math.floor(a / 1000)
  const frac = String(a % 1000).padStart(3, '0').replace(/0+$/, '')
  return `${sign}${int}${frac ? '.' + frac : ''}`
}

export type StockState = 'ok' | 'low' | 'none' | 'archived'

/** B-PARTS-9: nothing → red «Չկա», below the minimum → amber «Քիչ», else «Առկա»; an archived part says so. */
export function stockState(total: string, low: boolean, archived = false): StockState {
  if (archived) return 'archived'
  if ((toMilli(total) ?? 0) <= 0) return 'none'
  return low ? 'low' : 'ok'
}
export const STATE_TONE = { ok: 'green', low: 'orange', none: 'red', archived: 'gray' } as const

/** A code as the search reads it (C2, A8): lower case, no spaces, dashes, dots, slashes or underscores. */
export function normCode(s: string): string {
  return s.toLowerCase().replace(/[\s\-–_./]/g, '')
}

/**
 * The part of `code` the search `q` matched, for its highlight: [before, match, after]; the code's own dashes and spaces
 * stay where they are. No match → [code, '', ''].
 */
export function splitHit(code: string, q: string): [string, string, string] {
  const nq = normCode(q)
  if (!nq) return [code, '', '']
  const idx: number[] = []
  for (let i = 0; i < code.length; i++) if (!/[\s\-–_./]/.test(code[i]!)) idx.push(i)
  const at = idx.map((i) => code[i]).join('').toLowerCase().indexOf(nq)
  if (at < 0) return [code, '', '']
  const a = idx[at]!
  const b = idx[at + nq.length - 1]! + 1
  return [code.slice(0, a), code.slice(a, b), code.slice(b)]
}

/** The code other than the OEM one that the search matched («Համընկավ՝ TRW GDB 7891»), or null. */
export function matchedOther(codes: string[], oem: string | null, q: string): string | null {
  const nq = normCode(q)
  if (!nq || (oem && normCode(oem).includes(nq))) return null
  return codes.find((c) => c !== oem && normCode(c).includes(nq)) ?? null
}

export interface CellHit { id: number; full: string; parts: number; rackId: number; rackName: string | null; hit: [string, string, string] }

/** A8: the cells whose full code holds the typed text («03-12», «a0312»), in the tree's order, at most `limit`. */
export function findCells(tree: TreeRow[], q: string, limit = 50): CellHit[] {
  const nq = normCode(q)
  if (!nq) return []
  const out: CellHit[] = []
  for (const row of tree)
    for (const rack of row.racks)
      for (const cell of rack.cells) {
        if (out.length >= limit) return out
        if (normCode(cell.full_code).includes(nq))
          out.push({ id: cell.id, full: cell.full_code, parts: cell.parts, rackId: rack.id, rackName: rack.name, hit: splitHit(cell.full_code, q) })
      }
  return out
}

/** The rack and the row a cell belongs to. */
export function cellHome(tree: TreeRow[], cellId: number): { row: TreeRow; rack: TreeRack } | null {
  for (const row of tree) for (const rack of row.racks) if (rack.cells.some((c) => c.id === cellId)) return { row, rack }
  return null
}

/** A rack's full code («A-03»). */
export const rackFull = (row: { code: string }, rack: { code: string }) => `${row.code}-${rack.code}`

/** B-PLACES-12: how many of a rack's (or a row's) cells hold parts, how many parts, and which cells. */
export function occupancy(racks: TreeRack[]): { cells: number; parts: number; codes: string[] } {
  const busy = racks.flatMap((r) => r.cells).filter((c) => c.parts > 0)
  return { cells: busy.length, parts: busy.reduce((a, c) => a + c.parts, 0), codes: busy.map((c) => c.full_code) }
}

export const MAX_CELLS = 200

export interface CellsPlan { codes: { code: string; full: string; exists: boolean }[]; fresh: string[]; existing: string[]; error: 'range' | 'many' | null }

/**
 * A5, B-GENERATOR-2…5: the cells «from … to» would make in `rack` (`A-03`): the code with at least two digits (01), the
 * existing ones named and skipped, at most 200 at once. The server makes the same list (StructureService::cellRange).
 */
export function cellsPlan(rackCode: string, existing: string[], from: string, to: string, width = 2): CellsPlan {
  const empty: CellsPlan = { codes: [], fresh: [], existing: [], error: null }
  if (!/^\d+$/.test(from.trim()) || !/^\d+$/.test(to.trim())) return { ...empty, error: 'range' }
  const a = Number(from)
  const b = Number(to)
  if (a > b) return { ...empty, error: 'range' }
  if (b - a + 1 > MAX_CELLS) return { ...empty, error: 'many' }
  const have = new Set(existing.map((c) => c.toUpperCase()))
  const codes = []
  for (let n = a; n <= b; n++) {
    const code = String(n).padStart(width, '0')
    codes.push({ code, full: `${rackCode}-${code}`, exists: have.has(code.toUpperCase()) })
  }
  return { codes, fresh: codes.filter((c) => !c.exists).map((c) => c.full), existing: codes.filter((c) => c.exists).map((c) => c.full), error: null }
}

/** «A-06-01 … A-06-08» for a long run, the codes themselves for up to three. */
export function codesText(codes: string[]): string {
  if (codes.length <= 3) return codes.join(', ')
  return `${codes[0]} … ${codes[codes.length - 1]}`
}

/** D-AS-16 (B-STOCK-10): the units counted in whole numbers only — `App\Models\Part::WHOLE_UNITS`. */
export const WHOLE_UNITS: readonly string[] = ['հատ', 'հավաքածու']

export const countsWhole = (unit: string | null | undefined): boolean => WHOLE_UNITS.includes(unit ?? '')

/** A quantity fits its unit: any (three decimals) for լ, կգ, մ; a whole number for «հատ», «հավաքածու». */
export function fitsUnit(value: string, unit: string | null | undefined): boolean {
  const m = toMilli(value)
  return m === null || !countsWhole(unit) || m % 1000 === 0
}

export type QtyError = 'invalid' | 'whole' | 'positive' | 'tooMuch' | 'same' | null

/**
 * B-STOCK-10, -11, -13: add > 0; set ≥ 0 and not the same number; move > 0 and ≤ the source's quantity — the unit's
 * precision kept: three decimals, a whole number for «հատ», «հավաքածու» (`unit` — D-AS-16). `have` is the place's
 * quantity now (thousandths).
 */
export function qtyError(mode: 'add' | 'set' | 'move', value: string, have = 0, unit?: string | null): QtyError {
  const m = toMilli(value)
  if (m === null) return 'invalid'
  if (!fitsUnit(value, unit)) return 'whole'
  if (mode === 'set') return m === have ? 'same' : null
  if (m <= 0) return 'positive'
  if (mode === 'move' && m > have) return 'tooMuch'
  return null
}

/** The stepper's next value: one press = 1 of any unit (B-STOCK-7 as amended), never below `min`; «−» on a value
 *  already at or under the floor leaves it as it is (never «less» that adds). */
export function step(value: string, dir: 1 | -1, min = 1000): string {
  const m = toMilli(value) ?? 0
  if (dir < 0 && m - 1000 < min) return m < min ? value : fromMilli(min)
  return fromMilli(Math.max(min, m + dir * 1000))
}

/** C1: the kinds' order to send — every kind of the section as the person left them (a new kind with the id the server
 *  gave it), or null when nothing moved; a kind still without an id makes no order yet. */
export function kindsOrder(drafts: { id: number | null }[], before: number[]): number[] | null {
  if (drafts.some((k) => k.id === null)) return null
  const ids = drafts.map((k) => k.id as number)
  return ids.length === before.length && ids.every((id, i) => id === before[i]) ? null : ids
}

/** Years of a model: «2022–», «2018–2022», «—». */
export function yearsText(from: number | null, to: number | null): string {
  if (!from && !to) return '—'
  return `${from ?? ''}–${to ?? ''}`
}

/** Moves one item of a list from `from` to `to` (C1's kinds reorder). */
export function reorder<T>(list: readonly T[], from: number, to: number): T[] {
  const out = list.slice()
  if (from < 0 || from >= out.length || to < 0 || to >= out.length || from === to) return out
  const [x] = out.splice(from, 1)
  out.splice(to, 0, x!)
  return out
}

/** The kind and section names in the person's language, by their ids (the list's rows carry the Armenian ones). */
export function pick<T extends { name_hy: string; name_en?: string | null }>(x: T | undefined, en: boolean): string {
  if (!x) return ''
  return en && x.name_en ? x.name_en : x.name_hy
}
