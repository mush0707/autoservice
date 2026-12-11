/**
 * Պատվերներ' own logic (AS-009), apart from the markup so Vitest reads it alone: what each status allows (B-ORDER-2,
 * -5…7), the steps line built from the history (B-ORDER-3, B-INVOICE-9), money in the invoice's currency (minor units,
 * never floats — CLAUDE.md rule 4), the preview's sums by order (B-INVOICE-3…5), the damaged's limits and the receive
 * summary (B-INVOICE-6…8), the remaining's picking within one supplier (B-REMAIN-*). Quantities are the server's text
 * («140», «2.5») counted in thousandths through the warehouse's helpers.
 */
import { fitsUnit, fmtQty, fromMilli, toMilli } from '@/warehouse/logic'
import type { BadgeTone } from '@/ui'
import type { Change, InvoiceStatus, OrderStatus, Preview, PreviewOrder, PreviewRow, RemainingLine } from './types'

/** The order's way, in its order; «cancelled» stands apart (B-ORDER-3). */
export const FLOW: OrderStatus[] = ['draft', 'waiting', 'active', 'pickup', 'at_customs', 'received']
export const INVOICE_FLOW: InvoiceStatus[] = ['pickup', 'at_customs', 'received']
export const STATUSES: OrderStatus[] = [...FLOW, 'cancelled']

/** B-ORDER-1: one colour per status, always with its word (B-BADGE-2) — the approved design's. */
export const STATUS_TONE: Record<OrderStatus, BadgeTone> = {
  draft: 'gray',
  waiting: 'yellow',
  active: 'blue',
  pickup: 'purple',
  at_customs: 'cyan',
  received: 'green',
  cancelled: 'red',
}

export const EDITABLE: OrderStatus[] = ['draft', 'waiting']
export const CANCELLABLE: OrderStatus[] = ['draft', 'waiting', 'active']
export const INVOICED: OrderStatus[] = ['pickup', 'at_customs', 'received']

export type OrderAction = 'cancel' | 'edit' | 'toWaiting' | 'activate'
export interface ActionView { key: OrderAction; variant: 'main' | 'secondary' | 'danger'; disabled: boolean }

/**
 * B-ORDER-2, -5, -6: the order page's actions, in the design's order (cancel, edit, the main step). From «active» the order
 * is read-only — only its cancel; once in an invoice the cancel stays in view, disabled, with its reason (D-AS-13 Q1);
 * a received or cancelled order has none. Only the actions the person's keys allow (`manage` — orders.manage).
 */
export function orderActions(status: OrderStatus, manage: boolean): ActionView[] {
  if (!manage) return []
  const out: ActionView[] = []
  if (CANCELLABLE.includes(status)) out.push({ key: 'cancel', variant: 'danger', disabled: false })
  if (status === 'pickup' || status === 'at_customs') out.push({ key: 'cancel', variant: 'danger', disabled: true })
  if (EDITABLE.includes(status)) out.push({ key: 'edit', variant: 'secondary', disabled: false })
  if (status === 'draft') out.push({ key: 'toWaiting', variant: 'main', disabled: false })
  if (status === 'waiting') out.push({ key: 'activate', variant: 'main', disabled: false })
  return out
}

export interface StepView { status: OrderStatus; who: string | null; at: string | null; done: boolean; current: boolean }

/**
 * B-ORDER-3: the six steps with who and when under each one passed; the current is the last of the way the order reached
 * (for a cancelled order, the step it was cancelled from). A step passed twice (a remaining given back) shows its first time.
 */
export function orderSteps(history: Pick<Change, 'to' | 'who' | 'at'>[], status: OrderStatus): StepView[] {
  const first = new Map<OrderStatus, { who: string; at: string }>()
  for (const h of history) if (!first.has(h.to)) first.set(h.to, { who: h.who, at: h.at })
  const reached = status === 'cancelled' ? [...history].reverse().find((h) => h.to !== 'cancelled')?.to ?? 'draft' : status
  const cur = FLOW.indexOf(reached)
  return FLOW.map((s, i) => ({ status: s, who: first.get(s)?.who ?? null, at: first.get(s)?.at ?? null, done: i < cur, current: i === cur }))
}

/** B-INVOICE-9: the invoice's three steps, the same way. */
export function invoiceSteps(history: { to: OrderStatus; who: string; at: string }[], status: InvoiceStatus): StepView[] {
  const cur = INVOICE_FLOW.indexOf(status)
  return INVOICE_FLOW.map((s, i) => {
    const h = history.find((x) => x.to === s)
    return { status: s, who: h?.who ?? null, at: h?.at ?? null, done: i < cur, current: i === cur }
  })
}

/** The invoice's next step and who may take it (B-INVOICE-9): pickup → «Հասել է մաքսային» (orders.manage), at customs →
 *  «Ստացված» (orders.receive), received → none. */
export function invoiceStep(status: InvoiceStatus): { key: 'customs' | 'receive'; permission: string } | null {
  if (status === 'pickup') return { key: 'customs', permission: 'orders.manage' }
  if (status === 'at_customs') return { key: 'receive', permission: 'orders.receive' }
  return null
}

const NO_MINOR = ['JPY', 'KRW', 'VND', 'CLP', 'ISK', 'UGX']
/** The currency's minor digits — the server reader's own list (App\Orders\Invoice\InvoiceReader::minorDigits). */
export const minorDigits = (currency: string | null | undefined) => (NO_MINOR.includes(String(currency ?? '').toUpperCase()) ? 0 : 2)

/** «1 260.04 USD» from 126004 minor units; the currency only when asked. Integers all the way (CLAUDE.md rule 4). */
export function fmtMoney(minor: number | null | undefined, currency: string | null | undefined, withCode = true): string {
  if (minor === null || minor === undefined) return '—'
  const d = minorDigits(currency)
  const sign = minor < 0 ? '−' : ''
  const a = Math.abs(Math.trunc(minor))
  const int = Math.floor(a / 10 ** d)
  const frac = d ? '.' + String(a % 10 ** d).padStart(d, '0') : ''
  const s = `${sign}${String(int).replace(/\B(?=(\d{3})+(?!\d))/g, ' ')}${frac}`
  return withCode && currency ? `${s} ${currency}` : s
}

/** «+5», «−10», «0» — a difference of two quantities, in thousandths (B-INVOICE-3: in the file vs ordered). */
export function diffText(a: string, b: string): { text: string; off: boolean } {
  const d = (toMilli(a) ?? 0) - (toMilli(b) ?? 0)
  if (d === 0) return { text: '0', off: false }
  return { text: (d > 0 ? '+' : '−') + fmtQty(fromMilli(Math.abs(d))), off: true }
}

/** B-INVOICE-4: the preview's tiles — the orders that move, the rows taken and ignored, the amount of what counts. */
export function previewStats(p: Preview): { orders: number; taken: number; ignored: number; amount: number; quantity: string } {
  return {
    orders: p.orders.filter((o) => o.moves).length,
    taken: p.totals.rows,
    ignored: p.totals.ignored,
    amount: p.totals.amount,
    quantity: p.totals.quantity,
  }
}

/** B-INVOICE-3: a group's rows beside its lines — per row the line's ordered quantity (by the part), or none when ignored. */
export function orderedOf(order: Preview['orders'][number], partId: number | null | undefined): string | null {
  if (!partId) return null
  return order.lines.find((l) => l.part.id === partId)?.ordered ?? null
}

export interface PreviewGroup {
  key: string
  /** The order the rows found (always active), or null for the rows of an order not ours or not active. */
  order: PreviewOrder | null
  orderNo: string
  /** That order when it is ours but not active (its badge), else null — «մերը չէ». */
  other: PreviewRow['other'] | null
  moves: boolean
  taken: number
  rows: { row: PreviewRow; ordered: string | null; diff: { text: string; off: boolean } | null }[]
}

/**
 * B-INVOICE-3, -5: the preview's blocks — one per order the file found, its rows with the line's ordered quantity and the
 * difference of the file's total for that line; then the ignored rows of orders not ours / not active, grouped by the
 * ORDER NO the file gives them.
 */
export function previewGroups(p: Preview): PreviewGroup[] {
  const out: PreviewGroup[] = p.orders.map((o) => ({
    key: `o${o.id}`,
    order: o,
    orderNo: o.supplier_order_no,
    other: null,
    moves: o.moves,
    taken: o.rows.filter((r) => !r.is_ignored).length,
    rows: o.rows.map((r) => {
      const line = !r.is_ignored && r.part ? o.lines.find((l) => l.part.id === r.part!.id) : undefined
      return { row: r, ordered: line?.ordered ?? null, diff: line ? diffText(line.in_file, line.ordered) : null }
    }),
  }))
  const byNo = new Map<string, PreviewRow[]>()
  for (const r of p.ignored) byNo.set(r.order_no, [...(byNo.get(r.order_no) ?? []), r])
  for (const [no, rows] of byNo) {
    out.push({ key: `n${no}`, order: null, orderNo: no, other: rows[0]?.other ?? null, moves: false, taken: 0, rows: rows.map((r) => ({ row: r, ordered: null, diff: null })) })
  }
  return out
}

/** B-INVOICE-6: a damaged quantity's problem — empty is 0; negative, beyond three decimals or above the row's is refused;
 *  a fraction for a part counted whole (`unit` — D-AS-16) is `whole`. */
export type DamagedProblem = 'invalid' | 'whole' | 'over' | null
export function damagedProblem(value: string | undefined, rowQty: string, unit?: string | null): DamagedProblem {
  const v = String(value ?? '').trim()
  if (v === '') return null
  const m = toMilli(v)
  if (m === null) return 'invalid'
  if (!fitsUnit(v, unit)) return 'whole'
  if (m > (toMilli(rowQty) ?? 0)) return 'over'
  return null
}

/** B-INVOICE-7: «Պահեստ կմտնի 187 · Վթարված 3» — the good and the damaged of the rows that count, in thousandths; a row
 *  with a problem counts as all good until fixed (the save stays off — B-INVOICE-6). */
export function receiveSummary(rows: { id: number; quantity: string; is_ignored: boolean; part?: { unit: string } | null }[], damaged: Record<number, string>): { good: number; bad: number; problems: number } {
  let good = 0
  let bad = 0
  let problems = 0
  for (const r of rows) {
    if (r.is_ignored) continue
    const q = toMilli(r.quantity) ?? 0
    const p = damagedProblem(damaged[r.id], r.quantity, r.part?.unit)
    const d = p ? 0 : (toMilli(damaged[r.id] || '0') ?? 0)
    if (p) problems++
    bad += d
    good += q - d
  }
  return { good, bad, problems }
}

/** The damaged as the server takes them: only the rows with a quantity above 0 (`damaged[<invoice line id>]`). */
export function damagedPayload(damaged: Record<number, string>): Record<number, string> {
  const out: Record<number, string> = {}
  for (const [id, v] of Object.entries(damaged)) {
    const m = toMilli(v)
    if (m) out[Number(id)] = fromMilli(m)
  }
  return out
}

/** B-REMAIN-4: the suppliers of the general «Մնացած», each with its count of lines; the first with lines is the default. */
export function remainingSuppliers(lines: RemainingLine[]): { id: number; name: string; count: number }[] {
  const map = new Map<number, { id: number; name: string; count: number }>()
  for (const l of lines) {
    if (!l.supplier) continue
    const s = map.get(l.supplier.id) ?? { id: l.supplier.id, name: l.supplier.name, count: 0 }
    s.count++
    map.set(l.supplier.id, s)
  }
  return [...map.values()].sort((a, b) => a.name.localeCompare(b.name))
}

export interface RemainPick { on: boolean; quantity: string }

/** B-REMAIN-5: a picked line proposes its remaining quantity; the picks of one supplier only. */
export function initialPicks(lines: RemainingLine[]): Record<number, RemainPick> {
  return Object.fromEntries(lines.map((l) => [l.id, { on: false, quantity: l.remaining }]))
}

/** B-REMAIN-6: the foot's «Նշված է 2 տող · 3 միավոր» and what «Ստեղծել նոր պատվեր» sends. A picked quantity that is not
 *  above 0, or a fraction of a part counted whole (D-AS-16), keeps the button off (`invalid`). */
export function pickedSummary(lines: RemainingLine[], picks: Record<number, RemainPick>): { lines: number; units: number; invalid: number; payload: { line_id: number; quantity: string }[] } {
  let units = 0
  let invalid = 0
  const payload: { line_id: number; quantity: string }[] = []
  for (const l of lines) {
    const p = picks[l.id]
    if (!p?.on) continue
    const m = toMilli(p.quantity)
    if (!m || m <= 0 || !fitsUnit(p.quantity, l.part.unit)) {
      invalid++
      continue
    }
    units += m
    payload.push({ line_id: l.id, quantity: fromMilli(m) })
  }
  return { lines: payload.length + invalid, units, invalid, payload }
}

/** O2 / O3: the form's foot — «3 տող · 50 միավոր» (thousandths summed). */
export function linesSummary(lines: { quantity: string }[]): { lines: number; units: number } {
  return { lines: lines.length, units: lines.reduce((a, l) => a + (toMilli(l.quantity) ?? 0), 0) }
}

/** «24 KB» — a file's size as the design writes it. */
export function fileSize(bytes: number | null | undefined): string {
  if (!bytes) return ''
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`
  return `${(bytes / 1024 / 1024).toFixed(1)} MB`
}
