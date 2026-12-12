/**
 * «Ելք»'s logic (AS-023): what the windows count before anything is sent — the server decides (B-NUMBER-3), these only
 * say it early on the field the person acts on (G-UX-05). Quantities in thousandths (`toMilli`), money in whole drams.
 */
import { fromMilli, toMilli, countsWhole } from '@/warehouse/logic'
import type { WoPart } from '@/clients/types'
import type { ExPlace, FeedRow } from './types'

/** B-EXIT-5: W2's answer prefilled from the fullest place (the list comes fullest first): each takes what it can. */
export function prefillAnswer(places: readonly ExPlace[], asked: string): Record<number, string> {
  let left = toMilli(asked) ?? 0
  const out: Record<number, string> = {}
  for (const p of [...places].sort((a, b) => (toMilli(b.free) ?? 0) - (toMilli(a.free) ?? 0))) {
    const free = Math.max(0, toMilli(p.free) ?? 0)
    const take = Math.min(left, free)
    out[p.stock_id] = fromMilli(take)
    left -= take
  }
  return out
}

export interface AnswerState {
  /** the sum given, in thousandths */
  sum: number
  /** what stays missing: asked − given (never below 0) */
  missing: number
  /** the places asked above their free quantity (B-EXIT-6) */
  over: number[]
  /** a fraction typed for a unit counted whole (D-AS-16) */
  fraction: number[]
  /** the sum above the quantity asked */
  aboveAsked: boolean
  /** what is sent: each place above 0 */
  picks: { stock_id: number; quantity: string }[]
}

/** W2: the picks against their places and the quantity asked (B-EXIT-6). */
export function answerState(picks: Record<number, string>, places: readonly ExPlace[], asked: string, unit: string): AnswerState {
  const st: AnswerState = { sum: 0, missing: 0, over: [], fraction: [], aboveAsked: false, picks: [] }
  for (const p of places) {
    const m = toMilli(picks[p.stock_id] ?? '0') ?? 0
    if (m <= 0) continue
    if (m > (toMilli(p.free) ?? 0)) st.over.push(p.stock_id)
    if (countsWhole(unit) && m % 1000 !== 0) st.fraction.push(p.stock_id)
    st.sum += m
    st.picks.push({ stock_id: p.stock_id, quantity: fromMilli(m) })
  }
  const a = toMilli(asked) ?? 0
  st.aboveAsked = st.sum > a
  st.missing = Math.max(0, a - st.sum)
  return st
}

/** B-SALE-2, B-WORK-11: a line's amount — quantity × price rounded half up to a dram. */
export function lineAmount(quantity: string | null | undefined, price: number | null | undefined): number {
  const m = toMilli(quantity) ?? 0
  return Math.round((m * (price ?? 0)) / 1000)
}

/** A write-off has no number of its own: its id, drawn as the design's «D-0003». */
export const writeOffNo = (id: number) => `D-${String(id).padStart(4, '0')}`

/** A typed whole number of drams; empty → null. */
export function dramsOf(s: string | number | null | undefined): number | null {
  const d = String(s ?? '').replace(/\D/g, '')
  return d ? Number(d) : null
}

/** W4: one line's pick — how many come back and whether it came back broken (B-RETURN-1, -4, -5). */
export interface ReturnPick { quantity: string; broken: boolean }

/** W4: what goes back — the lines above 0, the ones above what may come back, the sum at the sale's prices. */
export function returnState(lines: readonly { id: number; price: number; returnable: string; part: { unit: string } }[], picks: Record<number, ReturnPick>) {
  let total = 0
  const over: number[] = []
  const fraction: number[] = []
  const payload: { sale_line_id: number; quantity: string; broken: boolean }[] = []
  for (const l of lines) {
    const p = picks[l.id]
    const m = toMilli(p?.quantity ?? '0') ?? 0
    if (m <= 0) continue
    if (m > (toMilli(l.returnable) ?? 0)) over.push(l.id)
    if (countsWhole(l.part.unit) && m % 1000 !== 0) fraction.push(l.id)
    total += Math.round((m * l.price) / 1000)
    payload.push({ sale_line_id: l.id, quantity: fromMilli(m), broken: !!p?.broken })
  }
  return { total, over, fraction, payload }
}

/** S5: the bill the handover makes — the works, each line issued (its amount), what is left out and why (B-EXIT-8, -10). */
export function handoverBill(parts: readonly WoPart[], works: readonly { price: number }[]) {
  const issued = parts.filter((p) => p.status === 'answered' && (toMilli(p.issued) ?? 0) > 0)
  const worksSum = works.reduce((a, w) => a + w.price, 0)
  const partsSum = issued.reduce((a, p) => a + p.amount, 0)
  const unanswered = parts.filter((p) => p.status === 'requested')
  const ordered = parts.filter((p) => p.status === 'answered' && p.order && (toMilli(p.missing) ?? 0) > 0)
  return { issued, worksSum, partsSum, total: worksSum + partsSum, unanswered, ordered }
}

/** S6: a line's pick — on or off, how many to order (it may differ from the missing — B-EXIT-11). */
export interface MissPick { on: boolean; quantity: string }

/** S6's step 1: every missing line picked with its missing quantity. */
export function initialMissPicks(lines: readonly WoPart[]): Record<number, MissPick> {
  return Object.fromEntries(lines.map((l) => [l.id, { on: true, quantity: fromMilli(toMilli(l.missing) ?? 0) }]))
}

/** S6: the picked lines with a quantity above 0 (whole for a unit counted whole) — what is sent; `bad` when one is not. */
export function missPayload(lines: readonly WoPart[], picks: Record<number, MissPick>) {
  const lines_: { line_id: number; quantity: string }[] = []
  const bad: number[] = []
  for (const l of lines) {
    const p = picks[l.id]
    if (!p?.on) continue
    const m = toMilli(p.quantity) ?? 0
    if (m <= 0 || (countsWhole(l.part.unit) && m % 1000 !== 0)) bad.push(l.id)
    else lines_.push({ line_id: l.id, quantity: fromMilli(m) })
  }
  return { lines: lines_, bad }
}

/** W1 «Վաճառք»'s row key: a sale and a return may share an id. */
export const feedKey = (r: FeedRow) => `${r.kind}-${r.id}`

/** The sale's window may be opened from a page that is not «Ելք» (S8, C3, the part's page) by this link (B-EXIT-16). */
export const saleHref = (id: number) => `/warehouse/exit?tab=sales&sale=${id}`
