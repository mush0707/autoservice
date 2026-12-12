/**
 * The site's client layer (AS-024, D-AS-48; B-SITE-2): one axios instance and the functions every page reads its data
 * through. They are the contract the server answers later (`/site-api/...`); now a mock adapter answers them from fixtures
 * (`mock/`), after a short delay, with a switch that fails any call (`?mock_fail=…`) to draw the error states.
 */
import axios, { AxiosError } from 'axios'
import type {
  Car, CarFilters, ChatInput, ChatReply, Make, Page, Part, PartFilters, Section, Service, ServiceGroup, Settings, SiteLocale,
  SiteRequest, SiteRequestInput,
} from './types'
import { createMockAdapter, failSwitch, MOCK_DELAY } from './mock/adapter'
import { translator } from '../i18n'

export const http = axios.create({ baseURL: '/site-api', timeout: 15000, headers: { Accept: 'application/json' } })
http.defaults.adapter = createMockAdapter({ delay: MOCK_DELAY, fail: failSwitch, t: translator, now: () => Date.now() })

/** The server answers in the visitor's language. */
export function setApiLocale(l: SiteLocale) {
  http.defaults.headers.common['Accept-Language'] = l
}

const get = async <T>(url: string, params?: object) => (await http.get<T>(url, { params })).data
const list = (v?: unknown[]) => (v?.length ? v.join(',') : undefined)

let settings: Promise<Settings> | null = null

export const api = {
  makes: () => get<Make[]>('/makes'),
  cars: {
    list: (f: CarFilters = {}) => get<Page<Car>>('/cars', { ...f, body: list(f.body), drive: list(f.drive), showroom: f.showroom ? 1 : undefined }),
    get: (id: number) => get<Car>(`/cars/${id}`),
  },
  sections: () => get<Section[]>('/sections'),
  parts: {
    list: (f: PartFilters = {}) => get<Page<Part>>('/parts', f),
    get: (id: number) => get<Part>(`/parts/${id}`),
  },
  services: {
    list: () => get<ServiceGroup[]>('/services'),
    get: (id: number) => get<Service>(`/services/${id}`),
  },
  /** The site's settings, read once a visit. */
  settings: {
    get: () => {
      settings ??= get<Settings>('/settings').catch((e) => {
        settings = null
        throw e
      })
      return settings
    },
  },
  requests: {
    create: async (input: SiteRequestInput) => (await http.post<SiteRequest>('/requests', input)).data,
  },
  chat: {
    /** One turn of the conversation (A1–A8): null starts one. `label` is what the visitor's press reads as in the chat. */
    send: async (conversation: string | null, message: ChatInput & { label?: string }) =>
      (await http.post<ChatReply>('/chat', { conversation, message })).data,
  },
}

/** 410: the record left the site (a sold car, an archived part — P3, P5). */
export const isGone = (e: unknown) => e instanceof AxiosError && e.response?.status === 410
export const isNotFound = (e: unknown) => e instanceof AxiosError && e.response?.status === 404
/** The body of a 410 (a car's model's other cars). */
export const goneData = <T>(e: unknown): T | null => (e instanceof AxiosError && e.response?.status === 410 ? (e.response.data as T) : null)

/** 422 / 429: the first message of each field, as the form draws it (G-UX-05). */
export function fieldErrors(e: unknown): Record<string, string> | null {
  if (!(e instanceof AxiosError) || ![422, 429].includes(e.response?.status ?? 0)) return null
  const errors = (e.response?.data as { errors?: Record<string, string[]> })?.errors ?? {}
  return Object.fromEntries(Object.entries(errors).map(([k, v]) => [k, v[0] ?? '']))
}
