/**
 * The public site's data contract (AS-024, D-AS-48): the shapes the server will answer later
 * (program/analysis/landing/db.md, the six (a) answers of scenarios.md). Money is whole drams; a text with no Russian yet
 * is null in `*_ru` and the site shows the Armenian (Q1 (a), B-SITE-5).
 */

export type SiteLocale = 'hy' | 'ru'

/** A text in the site's two languages; `ru` null = not translated yet. */
export interface I18nText {
  hy: string
  ru: string | null
}

export interface Make {
  id: number
  name: string
  models: { id: number; name: string }[]
}

export type Availability = 'showroom' | 'on_order' | 'sold'
export type Body = 'crossover' | 'sedan' | 'suv' | 'hatchback'
export type Drive = 'fwd' | 'rwd' | 'awd'

/** A car for sale (db.md § 1 + Q2 (a): the specs as columns and a free table). */
export interface Car {
  id: number
  make: string
  model: string
  model_id: number
  make_id: number
  year: number
  trim: string | null
  colour: I18nText
  /** drams, null = «Գինը՝ ըստ հարցման» */
  price: number | null
  availability: Availability
  lead_days_min: number | null
  lead_days_max: number | null
  body: Body
  drive: Drive
  power_kw: number | null
  battery_kwh: number | null
  range_km: number | null
  description: I18nText
  photos: number
  specs: { group: I18nText; rows: { name: I18nText; value: I18nText }[] }[]
  colours: { name: I18nText; hex: string }[]
}

export interface CarFilters {
  make?: number
  model?: number
  year?: number
  price_from?: number
  price_to?: number
  body?: Body[]
  drive?: Drive[]
  showroom?: boolean
  page?: number
}

export interface Page<T> {
  data: T[]
  total: number
  page: number
  per_page: number
}

export type SectionKind = 'parts' | 'accessories'

export interface Section {
  id: number
  kind: SectionKind
  name: I18nText
  kinds: { id: number; name: I18nText }[]
}

/** A part shown on the site: every part with a sale price > 0, not archived (D-AS-45 Q4). */
export interface Part {
  id: number
  name: I18nText
  code: string
  old_codes: string[]
  section_id: number
  kind_id: number
  /** drams; the catalogue's price at this moment (P9) */
  price: number
  /** «հատ» counts whole, «լ» does not */
  unit: 'pcs' | 'set' | 'l'
  /** the free quantity > 0 → «Առկա է» (Q4) */
  in_stock: boolean
  models: { make: string; model: string; years: string }[]
  side: 'left' | 'right' | null
  position: 'front' | 'rear' | null
}

export interface PartFilters {
  section?: SectionKind
  make?: number
  model?: number
  section_id?: number
  kind_id?: number
  q?: string
  page?: number
}

export interface ServiceGroup {
  id: number
  name: I18nText
  services: Service[]
}

export interface Service {
  id: number
  group_id: number
  name: I18nText
  /** drams; «սկսած …» when `from` (the library's base price) */
  price: number
  from: boolean
}

export interface Settings {
  name: string
  phone: string
  /** digits with the country code, for wa.me */
  whatsapp: string
  address: I18nText
  hours: { days: I18nText; time: I18nText }[]
  map: { lat: number; lng: number }
  /** «Կբերենք X–Y օրում» for a part not in stock (Q6 (a): one setting) */
  parts_days: { min: number; max: number }
}

export type RequestKind = 'car_order' | 'car_preorder' | 'test_drive' | 'service_booking' | 'part_order' | 'question'
export type DayPart = 'morning' | 'afternoon'

/** A visitor's request (db.md § 2, P8, P9). */
export interface SiteRequestInput {
  kind: RequestKind
  name: string
  phone: string
  car_id?: number | null
  part_id?: number | null
  service_id?: number | null
  quantity?: number | null
  with_service?: boolean
  /** YYYY-MM-DD — a test drive's / a booking's / an installation's day (Q3 (a)) */
  day?: string | null
  day_part?: DayPart | null
  message?: string | null
  conversation_id?: string | null
}

export interface SiteRequest {
  number: string
  kind: RequestKind
  /** the part's price kept at the moment of the request (P9) */
  price: number | null
  total: number | null
}

/** A refusal as Laravel answers it: 422 with the message on its field (G-UX-05). */
export interface ValidationFailure {
  message: string
  errors: Record<string, string[]>
}

// ── the assistant's chat (A1–A8) ──

export type Purpose = 'buy' | 'test_drive' | 'part' | 'service' | 'question' | 'other'

export interface PartFields {
  make: string
  model: string
  year: string
  part: string
  side: string
}

/** A structured answer of the assistant — never a price or a stock typed by the model (D-PX-986, A8). */
export type ChatCard =
  | { type: 'purpose' }
  | { type: 'cars'; ids: number[] }
  | { type: 'car_pick' }
  | { type: 'compare'; ids: [number, number] }
  | { type: 'fields'; fields: PartFields }
  | { type: 'parts'; ids: number[] }
  | { type: 'order'; part_id: number }
  | { type: 'services' }
  | { type: 'booking'; kind: 'test_drive' | 'service_booking'; car_id?: number | null; service_id?: number | null }
  | { type: 'done'; number: string; kind: RequestKind }
  | { type: 'whatsapp'; text: string }
  | { type: 'cap' }
  | { type: 'chips'; chips: { label: string; action: ChatAction }[] }

/** What the visitor did: words, a chip, a card's button. */
export type ChatAction =
  | { type: 'purpose'; purpose: Purpose }
  | { type: 'choose'; budget: string; body: string; range: string }
  | { type: 'compare'; ids: [number, number] }
  | { type: 'test_drive'; car_id?: number | null }
  | { type: 'fields'; fields: PartFields }
  | { type: 'order'; part_id: number }
  | { type: 'service'; service_id: number }
  | { type: 'requested'; number: string; kind: RequestKind }
  | { type: 'about_part'; part_id: number }
  | { type: 'about_car'; car_id: number }

export interface ChatInput {
  text?: string
  action?: ChatAction
}

export interface ChatMessage {
  id: number
  role: 'visitor' | 'agent'
  text: string
  cards: ChatCard[]
}

export interface ChatReply {
  conversation: string
  messages: ChatMessage[]
  misses: number
  /** A6: the month's cap reached or the model unreachable — the chat answers without it */
  capped: boolean
}
