/**
 * What the server will allow, refuse and keep for a visitor's request (P8, P9; B-SITE-14…18) — written here once for the
 * mock, the same rules the Form Request will hold later. A refusal is Laravel's 422: the message on its field, in words the
 * person can act on (G-UX-05).
 */
import type { RequestKind, SiteRequest, SiteRequestInput } from '../types'
import { PARTS } from './fixtures'

/** The clients' phone (app/Clients/Phone.php, D-AS-30): `+` and the digits, or null when the text is not a phone. */
export function normalisePhone(text: string): string | null {
  const s = text.trim()
  let plus = s.startsWith('+')
  if (!/^\+?[\d\s\-().]+$/.test(s)) return null
  let digits = s.replace(/\D/g, '')
  if (!plus && digits.startsWith('00')) {
    plus = true
    digits = digits.slice(2)
  }
  if (!plus) {
    if (digits.length === 11 && digits.startsWith('374')) digits = digits
    else if (digits.length === 9 && digits.startsWith('0')) digits = '374' + digits.slice(1)
    else if (digits.length === 8) digits = '374' + digits
    else digits = ''
  }
  if (digits.startsWith('374') && digits.length !== 11) return null
  return /^[1-9]\d{7,14}$/.test(digits) ? '+' + digits : null
}

const KINDS: RequestKind[] = ['car_order', 'car_preorder', 'test_drive', 'service_booking', 'part_order', 'question']
/** B-SITE-16: at most this many requests from one phone in an hour. */
export const REQUESTS_PER_HOUR = 5
/** B-SITE-17: a part's quantity. */
export const MAX_QUANTITY = 99

/** The messages, by key, so the mock answers in the visitor's language (resources/js/i18n/site-*.ts `site.err.*`). */
export type Translate = (key: string, params?: Record<string, unknown>) => string

export interface RequestBook {
  /** the last number given (H-0001 …) */
  last: number
  /** per normalised phone, the times (ms) of its requests */
  sent: Record<string, number[]>
}

export function validateRequest(input: SiteRequestInput, today: string, t: Translate): Record<string, string> {
  const errors: Record<string, string> = {}
  if (!KINDS.includes(input.kind)) errors.kind = t('site.err.kind')
  if (!input.phone?.trim()) errors.phone = t('site.err.phoneRequired')
  else if (!normalisePhone(input.phone)) errors.phone = t('site.err.phone')
  if ((input.name ?? '').length > 100) errors.name = t('site.err.nameLong')
  if ((input.message ?? '').length > 1000) errors.message = t('site.err.messageLong')
  const needsDay = input.kind === 'test_drive' || input.kind === 'service_booking' || (input.kind === 'part_order' && input.with_service)
  if (needsDay) {
    if (!input.day) errors.day = t('site.err.day')
    else if (input.day < today) errors.day = t('site.err.dayPast')
    if (!input.day_part) errors.day_part = t('site.err.dayPart')
  }
  if (input.kind === 'part_order') {
    const part = PARTS.find((p) => p.id === input.part_id)
    const q = Number(input.quantity)
    if (!part) errors.part_id = t('site.err.part')
    if (!Number.isFinite(q) || q <= 0) errors.quantity = t('site.err.qty')
    else if (q > MAX_QUANTITY) errors.quantity = t('site.err.qtyMax', { max: MAX_QUANTITY })
    else if (part && part.unit !== 'l' && !Number.isInteger(q)) errors.quantity = t('site.err.qtyWhole')
  }
  if ((input.kind === 'test_drive' || input.kind === 'car_order' || input.kind === 'car_preorder') && !input.car_id) errors.car_id = t('site.err.car')
  if (input.kind === 'service_booking' && !input.service_id) errors.service_id = t('site.err.service')
  return errors
}

/**
 * Takes a request: refusals first, then the hourly limit per phone (B-SITE-16), then the next number H-0001 and the part's
 * price kept as it is now (P9). Returns the errors or the request; `book` is changed only when it is taken.
 */
export function takeRequest(
  input: SiteRequestInput,
  book: RequestBook,
  now: number,
  t: Translate,
): { errors: Record<string, string> } | { request: SiteRequest } {
  const today = new Date(now).toISOString().slice(0, 10)
  const errors = validateRequest(input, today, t)
  if (Object.keys(errors).length) return { errors }
  const phone = normalisePhone(input.phone)!
  const recent = (book.sent[phone] ?? []).filter((at) => now - at < 3_600_000)
  if (recent.length >= REQUESTS_PER_HOUR) return { errors: { phone: t('site.err.tooMany') } }
  book.sent[phone] = [...recent, now]
  book.last += 1
  const part = input.kind === 'part_order' ? PARTS.find((p) => p.id === input.part_id) : undefined
  const qty = Number(input.quantity ?? 0)
  return {
    request: {
      number: 'H-' + String(book.last).padStart(4, '0'),
      kind: input.kind,
      price: part?.price ?? null,
      total: part ? Math.round(part.price * qty) : null,
    },
  }
}
