/**
 * The site's client layer on its mock (AS-024, B-SITE-2, -13…-18): the contract the server answers later — filters,
 * 410s, refusals on their fields, the numbering, the hourly limit, the fail switch.
 */
import axios, { AxiosError } from 'axios'
import { beforeEach, describe, expect, it } from 'vitest'
import { createMockAdapter, listCars, listParts } from '../api/mock/adapter'
import { normalisePhone, takeRequest, type RequestBook } from '../api/mock/requests'
import { fieldErrors, isGone } from '../api'
import { translator } from '../i18n'
import type { SiteRequestInput } from '../api/types'

const NOW = Date.parse('2026-12-12T10:00:00Z')
let fail = ''
let now = NOW
function client() {
  const http = axios.create({ baseURL: '/site-api' })
  http.defaults.adapter = createMockAdapter({ delay: 0, fail: () => fail, t: translator, now: () => now }, true)
  return http
}

beforeEach(() => {
  fail = ''
  now = NOW
})

describe('cars (P2, P3)', () => {
  it('shows only the published, not sold — «Սրահում» first', () => {
    const all = listCars({ page: 1 })
    expect(all.total).toBe(8)
    expect(all.data.every((c) => c.availability !== 'sold')).toBe(true)
    const first = all.data.findIndex((c) => c.availability !== 'showroom')
    expect(all.data.slice(first).every((c) => c.availability !== 'showroom')).toBe(true)
    expect(all.per_page).toBe(6)
  })

  it('filters by make, body, price and «Սրահում»', () => {
    expect(listCars({ make: 2 }).data.every((c) => c.make === 'Deepal')).toBe(true)
    expect(listCars({ body: ['sedan'] }).data.every((c) => c.body === 'sedan')).toBe(true)
    // a car «ըստ հարցման» (no price) never matches a price filter
    expect(listCars({ price_to: 20_000_000 }).data.every((c) => c.price !== null && c.price <= 20_000_000)).toBe(true)
    expect(listCars({ showroom: true }).data.every((c) => c.availability === 'showroom')).toBe(true)
    expect(listCars({ make: 3, showroom: true }).total).toBe(0)
  })

  it('a sold or unpublished car answers 410 with its model\'s other cars', async () => {
    const http = client()
    for (const id of [9, 10]) {
      const e = await http.get(`/cars/${id}`).catch((x) => x)
      expect(isGone(e)).toBe(true)
    }
    expect((await http.get('/cars/1')).data.model).toBe('S07')
    expect(((await http.get('/cars/77').catch((x) => x)) as AxiosError).response?.status).toBe(404)
  })
})

describe('parts (P4, P5)', () => {
  it('keeps parts and accessories apart and finds a part by an old code', () => {
    expect(listParts({ section: 'accessories' }).data.every((p) => p.section_id >= 6)).toBe(true)
    expect(listParts({ q: 'S07-4121010A' }).data.map((p) => p.id)).toEqual([1])
    expect(listParts({ q: 'լուսարձակ' }).total).toBe(3)
    expect(listParts({ make: 2, model: 21 }).data.every((p) => p.models.some((m) => m.model === 'S07'))).toBe(true)
  })

  it('an archived part or one without a price answers 410', async () => {
    const e = await client().get('/parts/99').catch((x) => x)
    expect(isGone(e)).toBe(true)
  })
})

describe('the fail switch', () => {
  it('fails every call, or one by its name, as a network error (P10)', async () => {
    const http = client()
    fail = 'cars.list'
    expect(((await http.get('/cars').catch((x) => x)) as AxiosError).code).toBe(AxiosError.ERR_NETWORK)
    expect((await http.get('/settings')).status).toBe(200)
    fail = 'all'
    expect(((await http.get('/settings').catch((x) => x)) as AxiosError).code).toBe(AxiosError.ERR_NETWORK)
  })
})

describe('requests (P8, P9)', () => {
  const t = translator('hy')
  const base: SiteRequestInput = { kind: 'question', name: 'Անի', phone: '091 234 567' }

  it('normalises the phone as the clients\' (D-AS-30)', () => {
    expect(normalisePhone('091 23-45-67')).toBe('+37491234567')
    expect(normalisePhone('91234567')).toBe('+37491234567')
    expect(normalisePhone('0037491234567')).toBe('+37491234567')
    expect(normalisePhone('+374 9123')).toBeNull()
    expect(normalisePhone('abc')).toBeNull()
  })

  it('numbers the requests H-0001, H-0002 and keeps the part\'s price', () => {
    const book: RequestBook = { last: 0, sent: {} }
    const a = takeRequest(base, book, NOW, t)
    const b = takeRequest({ ...base, kind: 'part_order', part_id: 5, quantity: 2, phone: '091 000 001' }, book, NOW, t)
    expect('request' in a && a.request.number).toBe('H-0001')
    expect('request' in b && b.request).toEqual({ number: 'H-0002', kind: 'part_order', price: 28_000, total: 56_000 })
  })

  it('refuses each field in words the person can act on', () => {
    const book: RequestBook = { last: 0, sent: {} }
    const r = takeRequest({ kind: 'test_drive', name: '', phone: '12', day: '2026-12-01', day_part: null }, book, NOW, t)
    expect('errors' in r && r.errors).toEqual({
      phone: 'Գրեք 8 թիվ, օրինակ՝ 091 234 567',
      day: 'Այդ օրն արդեն անցել է․ ընտրեք այսօր կամ հետո։',
      day_part: 'Ընտրեք՝ առավոտյան, թե կեսօրից հետո։',
      car_id: 'Ընտրեք մեքենան։',
    })
    const q = takeRequest({ ...base, kind: 'part_order', part_id: 5, quantity: 1.5 }, book, NOW, t)
    expect('errors' in q && q.errors.quantity).toBe('Այս ապրանքը վաճառվում է ամբողջով։')
    const big = takeRequest({ ...base, kind: 'part_order', part_id: 20, quantity: 100 }, book, NOW, t)
    expect('errors' in big && big.errors.quantity).toContain('99')
    expect(book.last).toBe(0)
  })

  it('a part with installation asks the day; pick-up does not (Q4, Q5)', () => {
    const book: RequestBook = { last: 0, sent: {} }
    const withSvc = takeRequest({ ...base, kind: 'part_order', part_id: 5, quantity: 1, with_service: true }, book, NOW, t)
    expect('errors' in withSvc && Object.keys(withSvc.errors)).toEqual(['day', 'day_part'])
    expect('request' in takeRequest({ ...base, kind: 'part_order', part_id: 5, quantity: 1 }, book, NOW, t)).toBe(true)
  })

  it('the sixth request from one phone in an hour is held back (429), the next hour goes', async () => {
    const http = client()
    for (let i = 0; i < 5; i++) expect((await http.post('/requests', base)).status).toBe(201)
    const e = await http.post('/requests', { ...base, phone: '+37491234567' }).catch((x) => x)
    expect((e as AxiosError).response?.status).toBe(429)
    expect(fieldErrors(e)).toEqual({ phone: 'Շատ հայտեր՝ փորձեք մի փոքր հետո կամ զանգեք։' })
    now += 3_600_000
    expect((await http.post('/requests', base)).data.number).toBe('H-0006')
  })

  it('answers in Russian, the Armenian where Russian is missing (Q1)', async () => {
    const e = await client().post('/requests', { kind: 'question', phone: '' }, { headers: { 'Accept-Language': 'ru' } }).catch((x) => x)
    expect(fieldErrors(e)?.phone).toBe('Напишите номер телефона, чтобы мы связались.')
  })
})
