/**
 * Հաճախորդներ / Տեխսպասարկում — the screens' own logic (AS-022), apart from the markup so Vitest reads it alone: a work
 * order's status and its tone (B-WORK-4, B-BADGE-2), the steps line from its history (B-WORK-9), a part line's state on
 * S8 (B-WORK-7, -8, -11, B-EXIT-6, -9, -10, -12), what is left out of the bill, the client's form sent as the server reads
 * it (B-CLIENT-2…4, -7), a typed whole number (drams, km), the client's purchases in one list (B-CLIENT-10).
 */
import type { BadgeTone } from '@/ui'
import { toMilli } from '@/warehouse/logic'
import type { CarView, Purchases, WoHistory, WoPart, WoStatus } from './types'

export const WO_STATUSES: readonly WoStatus[] = ['accepted', 'in_work', 'ready', 'handed_over', 'cancelled']
/** The open statuses (B-WORK-4): a work order changes only while in one of them (B-WORK-12). */
export const WO_OPEN: readonly WoStatus[] = ['accepted', 'in_work', 'ready']
/** The steps' road (B-WORK-9, B-EXIT-8); «Չեղարկված» stands apart, in the cancelled notice. */
export const WO_FLOW: readonly WoStatus[] = ['accepted', 'in_work', 'ready', 'handed_over']
/** The design's tones (D-AS-41): the word goes with the colour, never the colour alone (B-BADGE-2). */
export const WO_TONE: Record<WoStatus, BadgeTone> = { accepted: 'gray', in_work: 'blue', ready: 'purple', handed_over: 'green', cancelled: 'red' }

/** «Changan CS55 Plus» — a car's make and model; empty parts left out. */
export function carTitle(car: Pick<CarView, 'make' | 'model'> | { make?: string | null; model?: string | null }): string {
  return [car.make, car.model].filter(Boolean).join(' ')
}

/** «12.12.2026» of the server's «12.12.2026 14:05». */
export const dayOf = (at: string | null | undefined): string => (at ? at.slice(0, 10) : '—')

/** The next step a work order's main button takes (B-WORK-9): «Սկսել աշխատանքը», «Պատրաստ է», then «Հանձնել» (B-EXIT-8). */
export function nextStep(status: WoStatus): 'in_work' | 'ready' | 'handed_over' | null {
  return status === 'accepted' ? 'in_work' : status === 'in_work' ? 'ready' : status === 'ready' ? 'handed_over' : null
}

export interface WoStep { key: WoStatus; who: string | null; when: string | null; current: boolean }

/**
 * The steps line (S8, B-WORK-9): the road's four steps, each passed one with who and when from its history line; the
 * current one is the status — a cancelled order's, the last step it reached before the cancel.
 */
export function woSteps(history: readonly WoHistory[], status: WoStatus): WoStep[] {
  const passed = new Map<WoStatus, WoHistory>()
  for (const h of history) if (h.to !== 'cancelled') passed.set(h.to, h)
  const reached = status === 'cancelled' ? ([...history].reverse().find((h) => h.to === 'cancelled')?.from ?? 'accepted') : status
  return WO_FLOW.map((k) => {
    const h = passed.get(k)
    return { key: k, who: h?.who || null, when: h?.at ?? null, current: k === reached }
  })
}

/**
 * A part line's state on S8 — its badge: waiting for the warehouse; issued in full, in part (with the missing), «Չկա»;
 * the missing ordered («Պատվիրված · P-0007»); left at «Հանձնել» unanswered (B-EXIT-10); a cancelled order's issued parts
 * back on their shelves (B-EXIT-9).
 */
export type LineState = 'waiting' | 'given' | 'part' | 'none' | 'ordered' | 'dropped' | 'back'
export const LINE_TONE: Record<LineState, BadgeTone> = { waiting: 'yellow', given: 'green', part: 'orange', none: 'red', ordered: 'cyan', dropped: 'gray', back: 'gray' }

export function lineState(p: Pick<WoPart, 'status' | 'issued' | 'missing' | 'order'>, status: WoStatus): LineState {
  if (p.status === 'requested') return WO_OPEN.includes(status) ? 'waiting' : 'dropped'
  const issued = toMilli(p.issued) ?? 0
  if (status === 'cancelled' && issued > 0) return 'back'
  if (p.order) return 'ordered'
  if (issued === 0) return 'none'
  return (toMilli(p.missing) ?? 0) > 0 ? 'part' : 'given'
}

/** The lines S6 «Պատվիրել պակասը» would take: answered with less than asked, not ordered yet, while the order is open. */
export function missingLines(parts: readonly WoPart[], status: WoStatus): WoPart[] {
  if (!WO_OPEN.includes(status)) return []
  return parts.filter((p) => p.status === 'answered' && !p.order && (toMilli(p.missing) ?? 0) > 0)
}

/** What the totals card says is left out of the bill (B-WORK-11): a waiting request; a line issued in part. */
export function leftOut(parts: readonly WoPart[], status: WoStatus): { kind: 'waiting' | 'part'; part: WoPart }[] {
  const out: { kind: 'waiting' | 'part'; part: WoPart }[] = []
  for (const p of parts) {
    const s = lineState(p, status)
    if (s === 'waiting') out.push({ kind: 'waiting', part: p })
    else if (s === 'part' || (s === 'ordered' && (toMilli(p.issued) ?? 0) > 0)) out.push({ kind: 'part', part: p })
  }
  return out.slice(0, 3)
}

/** A typed whole number (drams, km): its digits read, spaces and separators ignored; null when there are none. */
export function wholeOf(s: string | number | null | undefined): number | null {
  const d = String(s ?? '').replace(/\D/g, '')
  return d ? Number(d) : null
}

/** «48 200» — a whole number with thin thousands. */
export function fmtWhole(n: number | null | undefined): string {
  return n === null || n === undefined ? '—' : String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' ')
}

/** The VIN's counter under its field («12 / 17»), its letters and digits only (B-CAR-2). */
export const vinCount = (vin: string): number => vin.replace(/[^0-9a-z]/gi, '').length

export interface CarDraft { model_id: string; year: string; plate: string; vin: string; mileage: string; note: string }
export const emptyCar = (): CarDraft => ({ model_id: '', year: '', plate: '', vin: '', mileage: '', note: '' })

/** C4's draft as the server reads it (`CarRequest`): empty strings as null, the numbers whole. */
export function carPayload(c: CarDraft): Record<string, string | number | null> {
  return {
    model_id: c.model_id ? Number(c.model_id) : null,
    year: wholeOf(c.year),
    plate: c.plate.trim() || null,
    vin: c.vin.trim() || null,
    mileage: wholeOf(c.mileage),
    note: c.note.trim() || null,
  }
}

export interface ClientDraft { kind: 'person' | 'company'; name: string; tax_number: string; email: string; note: string; phones: string[]; withCar: boolean; car: CarDraft }

/** C2's draft as the server reads it (`ClientRequest`): the empty phones left out (the first stays, so «at least one» is
 *  said on it — B-CLIENT-4), a person's ՀՎՀՀ not sent (B-CLIENT-3), the first car only when asked for (B-CLIENT-7). */
export function clientPayload(f: ClientDraft, withCarAllowed = true): Record<string, unknown> {
  const phones = f.phones.map((p) => p.trim())
  const kept = phones.filter((p, i) => p !== '' || i === 0)
  return {
    kind: f.kind,
    name: f.name.trim(),
    ...(f.kind === 'company' ? { tax_number: f.tax_number.trim() || null } : {}),
    email: f.email.trim() || null,
    note: f.note.trim() || null,
    phones: kept.map((phone) => ({ phone })),
    ...(withCarAllowed && f.withCar ? { car: carPayload(f.car) } : {}),
  }
}

/** The server's error keys of the payload above back to the draft's fields: `phones.2.phone` → the third typed phone
 *  (the empty ones in between were left out), `car.vin` → the car's VIN. */
export function phoneIndexOf(f: Pick<ClientDraft, 'phones'>, sentIndex: number): number {
  let n = -1
  for (let i = 0; i < f.phones.length; i++) {
    if (f.phones[i]!.trim() !== '' || i === 0) n++
    if (n === sentIndex) return i
  }
  return sentIndex
}

/** `saleId`: the sale whose window the row opens (a return's own sale — B-CLIENT-13, AS-023). */
export interface PurchaseItem { key: string; kind: 'sale' | 'return'; number: string; at: string | null; source: string | null; sale: string | null; saleId: number; total: number }

/** C3 «Գնումներ» (B-CLIENT-10): the sales and the returns as one list, newest first (by time, then the number). */
export function purchaseItems(p: Purchases | null | undefined): PurchaseItem[] {
  if (!p) return []
  const key = (at: string | null) => (at ? `${at.slice(6, 10)}${at.slice(3, 5)}${at.slice(0, 2)}${at.slice(11)}` : '')
  const items: PurchaseItem[] = [
    ...p.sales.map((s) => ({ key: `s${s.id}`, kind: 'sale' as const, number: s.number, at: s.at, source: s.work_order?.number ?? null, sale: null, saleId: s.id, total: s.total })),
    ...p.returns.map((r) => ({ key: `r${r.id}`, kind: 'return' as const, number: r.number, at: r.at, source: null, sale: r.sale.number, saleId: r.sale.id, total: r.total })),
  ]
  return items.sort((a, b) => key(b.at).localeCompare(key(a.at)) || b.number.localeCompare(a.number))
}

export interface OwnerChange { id: number; from: { id: number; name: string }; to: { id: number; name: string }; who: string; at: string | null }
export interface OwnerItem { id: number; name: string; since: string | null; until: string | null; now: boolean; who: string | null }

/**
 * C6's owners (B-CAR-6, -7): the owner now (since the last change), then each past owner newest first with their period
 * — from the change that gave them the car (none for the first) to the one that took it — and who moved it.
 */
export function ownersOf(owner: { id: number; name: string }, changes: readonly OwnerChange[]): OwnerItem[] {
  const out: OwnerItem[] = [{ id: owner.id, name: owner.name, since: dayOrNull(changes[0]?.at), until: null, now: true, who: changes[0]?.who || null }]
  changes.forEach((ch, i) => out.push({ id: ch.from.id, name: ch.from.name, since: dayOrNull(changes[i + 1]?.at), until: dayOrNull(ch.at), now: false, who: changes[i + 1]?.who || null }))
  return out
}
const dayOrNull = (at: string | null | undefined) => (at ? at.slice(0, 10) : null)
