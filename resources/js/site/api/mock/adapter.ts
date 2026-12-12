/**
 * The mock server (AS-024, D-AS-48): an axios adapter that answers the site's contract from the fixtures after a short
 * delay, the way Laravel will (200, 404, 410, 422, 429) — the server replaces it later without a page changing (B-SITE-2).
 *
 * A switch draws the error states: `?mock_fail=all` (or a function's name, `cars.list`, `chat.send` …) in the address fails
 * those calls with a network error until `?mock_fail=` clears it; `?mock_fail=cap` puts the chat over its monthly cap (A6).
 * The switch lasts the visit (sessionStorage).
 */
import { AxiosError, AxiosHeaders, type AxiosAdapter, type AxiosResponse, type InternalAxiosRequestConfig } from 'axios'
import type { Car, CarFilters, ChatInput, ChatReply, Page, Part, PartFilters, SiteLocale, SiteRequestInput } from '../types'
import { CARS, GONE_PART_IDS, MAKES, PARTS, SECTIONS, SERVICES, SETTINGS, UNPUBLISHED_CAR_ID } from './fixtures'
import { CHAT_LIMITS, newChat, turn, type ChatState } from './chat'
import { takeRequest, type RequestBook, type Translate } from './requests'

/** The delay of every answer: long enough to see the loading state, short enough to work (B-SITE-4). */
export const MOCK_DELAY = 350
const FAIL_KEY = 'site.mock.fail'
export const PER_PAGE = { cars: 6, parts: 9 } as const

export interface MockOptions {
  delay: number
  /** which calls fail: '' none, 'all', 'cap', or a function's name */
  fail: () => string
  t: (locale: SiteLocale) => Translate
  now: () => number
}

/** The fail switch from the address, kept for the visit. */
export function failSwitch(): string {
  try {
    const q = new URLSearchParams(location.search)
    if (q.has('mock_fail')) sessionStorage.setItem(FAIL_KEY, q.get('mock_fail') ?? '')
    return sessionStorage.getItem(FAIL_KEY) ?? ''
  } catch {
    return ''
  }
}

type Handler = (m: RegExpMatchArray, body: unknown, params: Record<string, unknown>, locale: SiteLocale) => [number, unknown]
const routes: [string, RegExp, string, Handler][] = []
const on = (method: string, path: RegExp, name: string, h: Handler) => routes.push([method, path, name, h])

const num = (v: unknown) => (v === undefined || v === null || v === '' ? undefined : Number(v))

export function listCars(f: CarFilters): Page<Car> {
  const shown = CARS.filter((c) => c.availability !== 'sold')
    .filter((c) => !f.make || c.make_id === f.make)
    .filter((c) => !f.model || c.model_id === f.model)
    .filter((c) => !f.year || c.year === f.year)
    .filter((c) => !f.price_from || (c.price !== null && c.price >= f.price_from))
    .filter((c) => !f.price_to || (c.price !== null && c.price <= f.price_to))
    .filter((c) => !f.body?.length || f.body.includes(c.body))
    .filter((c) => !f.drive?.length || f.drive.includes(c.drive))
    .filter((c) => !f.showroom || c.availability === 'showroom')
    // «Սրահում» first, then by the order kept (`sort` — the fixtures' order)
    .sort((a, b) => Number(b.availability === 'showroom') - Number(a.availability === 'showroom') || CARS.indexOf(a) - CARS.indexOf(b))
  return paginate(shown, f.page, PER_PAGE.cars)
}

export function listParts(f: PartFilters): Page<Part> {
  const q = (f.q ?? '').trim().toLowerCase()
  const sections = SECTIONS.filter((s) => s.kind === (f.section ?? 'parts')).map((s) => s.id)
  const make = MAKES.find((m) => m.id === f.make)
  const model = make?.models.find((m) => m.id === f.model)
  const shown = PARTS.filter((p) => sections.includes(p.section_id))
    .filter((p) => !f.section_id || p.section_id === f.section_id)
    .filter((p) => !f.kind_id || p.kind_id === f.kind_id)
    .filter((p) => !make || p.models.some((m) => m.make === make.name && (!model || m.model === model.name)))
    .filter(
      (p) =>
        !q ||
        p.name.hy.toLowerCase().includes(q) ||
        (p.name.ru ?? '').toLowerCase().includes(q) ||
        p.code.toLowerCase().includes(q) ||
        // an old code finds its part (P4)
        p.old_codes.some((c) => c.toLowerCase().includes(q)),
    )
  return paginate(shown, f.page, PER_PAGE.parts)
}

function paginate<T>(rows: T[], page: number | undefined, per: number): Page<T> {
  const last = Math.max(1, Math.ceil(rows.length / per))
  const p = Math.min(Math.max(1, page ?? 1), last)
  return { data: rows.slice((p - 1) * per, p * per), total: rows.length, page: p, per_page: per }
}

on('get', /^\/makes$/, 'makes.list', () => [200, MAKES])
on('get', /^\/cars$/, 'cars.list', (_m, _b, p) =>
  [200, listCars({
    make: num(p.make), model: num(p.model), year: num(p.year), price_from: num(p.price_from), price_to: num(p.price_to),
    body: p.body ? String(p.body).split(',') as CarFilters['body'] : undefined,
    drive: p.drive ? String(p.drive).split(',') as CarFilters['drive'] : undefined,
    showroom: p.showroom === true || p.showroom === '1', page: num(p.page),
  })])
on('get', /^\/cars\/(\d+)$/, 'cars.get', (m) => {
  const id = Number(m[1])
  const car = CARS.find((c) => c.id === id)
  if (car?.availability === 'sold' || id === UNPUBLISHED_CAR_ID) {
    // P3: a sold or unpublished car is gone — with its model's other cars
    const model = car?.model_id
    return [410, { message: 'gone', others: CARS.filter((c) => c.availability !== 'sold' && (c.model_id === model || !model)).slice(0, 3) }]
  }
  return car ? [200, car] : [404, { message: 'not found' }]
})
on('get', /^\/sections$/, 'sections.list', () => [200, SECTIONS])
on('get', /^\/parts$/, 'parts.list', (_m, _b, p) =>
  [200, listParts({
    section: p.section === 'accessories' ? 'accessories' : 'parts', make: num(p.make), model: num(p.model),
    section_id: num(p.section_id), kind_id: num(p.kind_id), q: p.q ? String(p.q) : undefined, page: num(p.page),
  })])
on('get', /^\/parts\/(\d+)$/, 'parts.get', (m) => {
  const id = Number(m[1])
  if (GONE_PART_IDS.includes(id)) return [410, { message: 'gone' }]
  const part = PARTS.find((x) => x.id === id)
  return part ? [200, part] : [404, { message: 'not found' }]
})
on('get', /^\/services$/, 'services.list', () => [200, SERVICES])
on('get', /^\/services\/(\d+)$/, 'services.get', (m) => {
  const s = SERVICES.flatMap((g) => g.services).find((x) => x.id === Number(m[1]))
  return s ? [200, s] : [404, { message: 'not found' }]
})
on('get', /^\/settings$/, 'settings.get', () => [200, SETTINGS])

/** The requests' book and the conversations, kept for the visit as the server would keep them. */
interface Store {
  book: RequestBook
  chats: Record<string, ChatState>
  hour: number[]
  /** which conversation each request number was made in — the chat believes only its own (B-SITE-29, -31) */
  issued?: Record<string, string>
}
const STORE_KEY = 'site.mock.store'
function load(): Store {
  try {
    const s = JSON.parse(sessionStorage.getItem(STORE_KEY) ?? 'null') as Store | null
    if (s?.book && s.chats) return s
  } catch {
    /* a private window: the visit starts empty */
  }
  return { book: { last: 0, sent: {} }, chats: {}, hour: [] }
}
function save(s: Store) {
  try {
    sessionStorage.setItem(STORE_KEY, JSON.stringify(s))
  } catch {
    /* kept in memory only */
  }
}

let store: Store = { book: { last: 0, sent: {} }, chats: {}, hour: [] }
let opts: MockOptions

on('post', /^\/requests$/, 'requests.create', (_m, body, _p, locale) => {
  const r = takeRequest(body as SiteRequestInput, store.book, opts.now(), opts.t(locale))
  save(store)
  if ('errors' in r) {
    const errors = Object.fromEntries(Object.entries(r.errors).map(([k, v]) => [k, [v]]))
    const status = r.errors.phone === opts.t(locale)('site.err.tooMany') ? 429 : 422
    return [status, { message: Object.values(r.errors)[0], errors }]
  }
  const conv = (body as SiteRequestInput).conversation_id
  if (conv) (store.issued ??= {})[r.request.number] = conv
  save(store)
  return [201, r.request]
})

on('post', /^\/chat$/, 'chat.send', (_m, body, _p, locale) => {
  const { conversation, message } = body as { conversation: string | null; message: ChatInput & { label?: string } }
  const t = opts.t(locale)
  const text = message.text ?? ''
  if (text.length > CHAT_LIMITS.chars) return [422, { message: t('site.err.chatLong'), errors: { text: [t('site.err.chatLong')] } }]
  const id = conversation && store.chats[conversation] ? conversation : `c${opts.now().toString(36)}`
  // a request's number is taken only when that request was made in this conversation, never on the visitor's word
  if (message.action?.type === 'requested' && store.issued?.[message.action.number] !== id) {
    return [422, { message: 'unknown request', errors: { action: ['unknown request'] } }]
  }
  const state = (store.chats[id] ??= newChat(locale))
  state.locale = locale
  const now = opts.now()
  store.hour = store.hour.filter((at) => now - at < 3_600_000)
  const capped = opts.fail() === 'cap' || store.hour.length >= CHAT_LIMITS.perHour
  const said = message.text ?? message.label ?? null
  let messages
  if (capped && (message.text || message.action)) {
    messages = [
      ...(said !== null ? [{ id: state.nextId++, role: 'visitor' as const, text: said, cards: [] }] : []),
      { id: state.nextId++, role: 'agent' as const, text: t('site.bot.cap'), cards: [{ type: 'cap' as const }] },
    ]
  } else {
    if (message.text || message.action) store.hour.push(now)
    messages = turn(state, message, said, t)
  }
  save(store)
  const reply: ChatReply = { conversation: id, messages, misses: state.misses, capped: capped || state.count > CHAT_LIMITS.perConversation }
  return [200, reply]
})

export function createMockAdapter(options: MockOptions, fresh = false): AxiosAdapter {
  opts = options
  store = fresh ? { book: { last: 0, sent: {} }, chats: {}, hour: [] } : load()
  return async (config: InternalAxiosRequestConfig): Promise<AxiosResponse> => {
    const method = (config.method ?? 'get').toLowerCase()
    const url = (config.url ?? '').replace(/^\/?/, '/')
    const params = (config.params ?? {}) as Record<string, unknown>
    const locale: SiteLocale = config.headers?.['Accept-Language'] === 'ru' ? 'ru' : 'hy'
    const body = typeof config.data === 'string' ? JSON.parse(config.data || 'null') : config.data
    if (opts.delay > 0) await new Promise((r) => setTimeout(r, opts.delay))
    const route = routes.find(([m, re]) => m === method && re.test(url))
    const name = route?.[2] ?? ''
    const fail = opts.fail()
    if (fail === 'all' || (fail && fail === name)) throw new AxiosError('Network Error', AxiosError.ERR_NETWORK, config)
    const [status, data] = route ? route[3](url.match(route[1])!, body, params, locale) : [404, { message: 'not found' }]
    const response: AxiosResponse = { data, status, statusText: String(status), headers: new AxiosHeaders(), config }
    if (status >= 400) throw new AxiosError(`Request failed with status code ${status}`, AxiosError.ERR_BAD_REQUEST, config, null, response)
    return response
  }
}
