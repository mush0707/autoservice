/**
 * The assistant's scripted answers (AS-024, D-AS-48: no model now) — scenarios.md A1–A8, B-SITE-25…36. The server will
 * answer the same contract later from Claude; the rules it keeps are the same: every price, stock, fit and date only from a
 * card of our data (A8), a miss counted (A5), the limits (A7), the cap (A6).
 */
import type { ChatAction, ChatCard, ChatInput, ChatMessage, Part, PartFields, SiteLocale } from '../types'
import { CARS, PARTS, SECTIONS, SETTINGS } from './fixtures'
import type { Translate } from './requests'

/** A7: a message's length, a conversation's messages, an address's messages an hour (B-SITE-33). */
export const CHAT_LIMITS = { chars: 1000, perConversation: 30, perHour: 60 } as const
/** A5: the miss that brings the WhatsApp card (B-SITE-31). */
export const MISSES_TO_HUMAN = 3

export interface ChatState {
  locale: SiteLocale
  misses: number
  /** the visitor's messages in this conversation */
  count: number
  /** where the conversation is: what the next free words mean */
  path: 'start' | 'part' | 'question'
  fields: PartFields | null
  /** what was tried, for the WhatsApp text (A5) */
  tried: string[]
  request: string | null
  nextId: number
}

export function newChat(locale: SiteLocale): ChatState {
  return { locale, misses: 0, count: 0, path: 'start', fields: null, tried: [], request: null, nextId: 1 }
}

const norm = (s: string) => s.toLowerCase().replace(/ё/g, 'е')

/** The words that name a part's kind (HY, Armenian in Latin letters, RU) → the kind's id in the fixtures' sections. */
const KIND_WORDS: [number, string[]][] = [
  [101, ['լուսարձակ', 'ֆար', 'fari', 'fara', 'far ', 'фар', 'headlight']],
  [102, ['լապտեր', 'lapter', 'фонар']],
  [201, ['կոճղակ', 'kochxak', 'kochghak', 'колодк', 'pads']],
  [202, ['սկավառակ', 'skavarak', 'диск', 'disk']],
  [301, ['յուղի', 'yughi', 'масл', 'oil']],
  [302, ['սրահի ֆիլտր', 'salon', 'салон', 'cabin']],
  [401, ['հայելի', 'hayeli', 'зеркал', 'mirror']],
  [402, ['բամպեր', 'bamper', 'бампер']],
  [501, ['մարտկոց', 'martkoc', 'аккумулятор', 'akkumulyator', 'battery']],
  [601, ['գորգ', 'gorg', 'коврик']],
  [701, ['մալուխ', 'malux', 'кабел', 'зарядк']],
]
const SIDE_WORDS: [string, string[]][] = [
  ['left', ['ձախ', 'dzax', 'dzakh', 'лев', 'left']],
  ['right', ['աջ', ' aj', 'прав', 'right']],
]
const POSITION_WORDS: [string, string[]][] = [
  ['front', ['առջև', 'arjev', 'arjevi', 'перед', 'front']],
  ['rear', ['հետև', 'hetev', 'hetevi', 'зад', 'rear']],
]
const PURPOSE_WORDS: [ChatAction & { type: 'purpose' }, string[]][] = [
  [{ type: 'purpose', purpose: 'test_drive' }, ['թեստ', 'test', 'тест']],
  [{ type: 'purpose', purpose: 'service' }, ['սերվիս', 'servis', 'сервис', 'ремонт', 'դիագնոստ', 'диагност', 'техобслуж']],
  [{ type: 'purpose', purpose: 'buy' }, ['մեքենա', 'meqena', 'mekena', 'машин', 'автомобил', 'գնել', 'купить']],
]

const findWord = <T>(text: string, table: [T, string[]][]): T | null => {
  const s = ' ' + norm(text) + ' '
  for (const [v, words] of table) if (words.some((w) => s.includes(w))) return v
  return null
}

function kindName(id: number, locale: SiteLocale): string {
  for (const s of SECTIONS) for (const k of s.kinds) if (k.id === id) return (locale === 'ru' && k.name.ru) || k.name.hy
  return ''
}

/** A3: the visitor's words → the fields card (car · part · side / position); empty fields stay empty to be filled. */
export function parseFields(text: string, t: Translate, locale: SiteLocale): { fields: PartFields; kind: number | null } {
  const s = norm(text)
  let make = ''
  let model = ''
  for (const c of CARS) {
    const m = norm(c.model)
    if (s.includes(m) || s.includes(m.replace('-', ''))) {
      make = c.make
      model = c.model
      break
    }
  }
  if (!make) for (const name of ['changan', 'deepal', 'nevo']) if (s.includes(name)) make = name[0]!.toUpperCase() + name.slice(1)
  const year = s.match(/\b(20[12]\d)\b/)?.[1] ?? ''
  const kind = findWord(text, KIND_WORDS)
  const side = findWord(text, SIDE_WORDS)
  const pos = findWord(text, POSITION_WORDS)
  const sideText = [side && t(`site.side.${side}`), pos && t(`site.pos.${pos}`)].filter(Boolean).join(' · ')
  return { fields: { make, model, year, part: kind ? kindName(kind, locale) : '', side: sideText }, kind }
}

/** The parts the fields point to: the kind (by its words or its name), the model, the side — at most three, in stock first. */
export function searchParts(fields: PartFields, locale: SiteLocale): Part[] {
  const kind =
    findWord(fields.part, KIND_WORDS) ??
    SECTIONS.flatMap((s) => s.kinds).find((k) => [k.name.hy, k.name.ru].some((n) => n && norm(fields.part).includes(norm(n))))?.id ??
    null
  if (kind === null) return []
  const side = findWord(fields.side, SIDE_WORDS) ?? findWord(fields.side, [['left', ['ձախ', 'лев']], ['right', ['աջ', 'прав']]])
  const pos = findWord(fields.side, POSITION_WORDS)
  const model = norm(fields.model)
  void locale
  return PARTS.filter(
    (p) =>
      p.kind_id === kind &&
      (!model || p.models.some((m) => norm(m.model) === model)) &&
      (!side || !p.side || p.side === side) &&
      (!pos || !p.position || p.position === pos),
  )
    .sort((a, b) => Number(b.in_stock) - Number(a.in_stock))
    .slice(0, 3)
}

/** A5: the WhatsApp message composed from the conversation — the visitor only presses send. */
export function whatsappText(state: ChatState, t: Translate): string {
  const f = state.fields
  const lines = [t('site.bot.waHello')]
  if (f && (f.make || f.model)) lines.push(t('site.bot.waCar', { car: [f.make, f.model, f.year].filter(Boolean).join(' ') }))
  if (f?.part) lines.push(t('site.bot.waPart', { part: f.part }))
  if (f?.side) lines.push(t('site.bot.waSide', { side: f.side }))
  if (state.tried.length) lines.push(t('site.bot.waTried', { tried: [...new Set(state.tried)].join(', ') }))
  lines.push(t('site.bot.waRequest', { number: state.request ?? '—' }))
  return lines.join('\n')
}

export function whatsappLink(text: string): string {
  return `https://wa.me/${SETTINGS.whatsapp.replace(/\D/g, '')}?text=${encodeURIComponent(text)}`
}

type Out = { text: string; cards?: ChatCard[] }

/** One turn: the visitor's words or press → the assistant's answers. `state` is changed in place. */
export function reply(state: ChatState, input: ChatInput, t: Translate): Out[] {
  if (!input.text && !input.action) return [{ text: t('site.bot.hello'), cards: [{ type: 'purpose' }] }]
  state.count += 1
  if (state.count > CHAT_LIMITS.perConversation) return [{ text: t('site.bot.cap'), cards: [{ type: 'cap' }] }]
  const a = input.action
  if (a) return act(state, a, t)
  const text = input.text!.trim()
  if (state.path === 'part') return partWords(state, text, t)
  const kind = findWord(text, KIND_WORDS)
  if (kind !== null) return partWords(state, text, t)
  const purpose = findWord(text, PURPOSE_WORDS)
  if (purpose) return act(state, purpose, t)
  state.tried.push(t('site.bot.triedWords'))
  return miss(state, t)
}

function partWords(state: ChatState, text: string, t: Translate): Out[] {
  const { fields, kind } = parseFields(text, t, state.locale)
  state.path = 'part'
  state.tried.push(t('site.bot.triedWords'))
  if (kind === null && !fields.model) return miss(state, t)
  state.fields = fields
  return [{ text: t('site.bot.fieldsIntro'), cards: [{ type: 'fields', fields }] }]
}

function miss(state: ChatState, t: Translate): Out[] {
  state.misses += 1
  if (state.misses >= MISSES_TO_HUMAN) {
    return [{ text: t('site.bot.miss3'), cards: [{ type: 'whatsapp', text: whatsappText(state, t) }] }]
  }
  if (state.misses === 1) {
    return [{ text: t('site.bot.miss1'), cards: [{ type: 'chips', chips: [
      { label: t('site.chat.p.part'), action: { type: 'purpose', purpose: 'part' } },
      { label: t('site.chat.p.buy'), action: { type: 'purpose', purpose: 'buy' } },
      { label: t('site.chat.p.service'), action: { type: 'purpose', purpose: 'service' } },
    ] }] }]
  }
  return [{ text: t('site.bot.miss2'), cards: [{ type: 'purpose' }] }]
}

function act(state: ChatState, a: ChatAction, t: Translate): Out[] {
  switch (a.type) {
    case 'purpose':
      state.path = a.purpose === 'part' ? 'part' : a.purpose === 'question' || a.purpose === 'other' ? 'question' : 'start'
      if (a.purpose === 'buy') return [{ text: t('site.bot.buyAsk'), cards: [{ type: 'car_pick' }] }]
      if (a.purpose === 'test_drive') return [{ text: t('site.bot.tdAsk'), cards: [{ type: 'booking', kind: 'test_drive' }] }]
      if (a.purpose === 'part') return [{ text: t('site.bot.partAsk') }]
      if (a.purpose === 'service') return [{ text: t('site.bot.svcAsk'), cards: [{ type: 'services' }] }]
      return [{ text: t('site.bot.freeAsk') }]
    case 'choose': {
      state.tried.push(t('site.bot.triedCar'))
      const budget = a.budget === 'any' ? Infinity : Number(a.budget) * 1_000_000
      const ids = CARS.filter(
        (c) =>
          c.availability !== 'sold' &&
          (a.body === 'any' || c.body === a.body) &&
          (budget === Infinity || (c.price !== null && c.price <= budget)) &&
          (a.range === 'any' || (c.range_km ?? 0) >= Number(a.range)),
      ).map((c) => c.id)
      if (!ids.length) return miss(state, t)
      const out: Out[] = [{ text: t('site.bot.carsFound', { n: ids.length }), cards: [{ type: 'cars', ids: ids.slice(0, 3) }] }]
      if (ids.length >= 2) {
        out.push({ text: t('site.bot.compareOffer'), cards: [{ type: 'chips', chips: [{ label: t('site.chat.compare'), action: { type: 'compare', ids: [ids[0]!, ids[1]!] } }] }] })
      }
      return out
    }
    case 'compare':
      return [{ text: t('site.bot.compare'), cards: [{ type: 'compare', ids: a.ids }] }]
    case 'test_drive':
      return [{ text: t('site.bot.tdWhen'), cards: [{ type: 'booking', kind: 'test_drive', car_id: a.car_id ?? null }] }]
    case 'about_car':
      return [{ text: t('site.bot.carHere'), cards: [{ type: 'cars', ids: [a.car_id] }] }]
    case 'about_part':
      state.path = 'part'
      return [{ text: t('site.bot.partHere'), cards: [{ type: 'parts', ids: [a.part_id] }] }]
    case 'fields': {
      state.fields = a.fields
      const found = searchParts(a.fields, state.locale)
      if (!found.length) {
        state.tried.push(t('site.bot.triedFields'))
        return miss(state, t)
      }
      const any = found.some((p) => p.in_stock)
      return [{
        text: any ? t('site.bot.partsFound') : t('site.bot.preorder', { min: SETTINGS.parts_days.min, max: SETTINGS.parts_days.max }),
        cards: [{ type: 'parts', ids: found.map((p) => p.id) }],
      }]
    }
    case 'order':
      return [{ text: t('site.bot.orderIntro'), cards: [{ type: 'order', part_id: a.part_id }] }]
    case 'service':
      return [{ text: t('site.bot.svcWhen'), cards: [{ type: 'booking', kind: 'service_booking', service_id: a.service_id }] }]
    case 'requested':
      state.request = a.number
      state.misses = 0
      return [{ text: t('site.bot.done'), cards: [{ type: 'done', number: a.number, kind: a.kind }] }]
  }
}

/** Builds the messages of one turn with their ids (the visitor's first, when they wrote or pressed something). */
export function turn(state: ChatState, input: ChatInput, visitorText: string | null, t: Translate): ChatMessage[] {
  const out: ChatMessage[] = []
  if (visitorText !== null) out.push({ id: state.nextId++, role: 'visitor', text: visitorText, cards: [] })
  for (const o of reply(state, input, t)) out.push({ id: state.nextId++, role: 'agent', text: o.text, cards: o.cards ?? [] })
  return out
}
