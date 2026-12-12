/**
 * The assistant's scripted conversation (A1–A8, B-SITE-28…36): the purpose question, the car path, the part path, the
 * misses up to WhatsApp, the limits and the cap — through the same `chat.send` the server will answer.
 */
import axios, { AxiosError } from 'axios'
import { beforeEach, describe, expect, it } from 'vitest'
import { createMockAdapter } from '../api/mock/adapter'
import { CHAT_LIMITS, newChat, parseFields, reply, searchParts, whatsappText } from '../api/mock/chat'
import type { ChatInput, ChatReply } from '../api/types'
import { translator } from '../i18n'

const t = translator('hy')
let fail = ''

function client() {
  const http = axios.create({ baseURL: '/site-api' })
  http.defaults.adapter = createMockAdapter({ delay: 0, fail: () => fail, t: translator, now: () => Date.now() }, true)
  let conversation: string | null = null
  const send = async (message: ChatInput & { label?: string }) => {
    const r = (await http.post<ChatReply>('/chat', { conversation, message })).data
    conversation = r.conversation
    return r
  }
  /** P9 inside the chat: the request made with this conversation's id, as the order card sends it */
  send.request = async () =>
    (await http.post<{ number: string }>('/requests', { kind: 'part_order', name: '', phone: '091 234 567', part_id: 1, quantity: 1, conversation_id: conversation })).data
  return send
}

beforeEach(() => {
  fail = ''
})

describe('A1: the first question', () => {
  it('asks «Ինչո՞վ օգնեմ» with the purposes', async () => {
    const send = client()
    const r = await send({})
    expect(r.messages).toEqual([{ id: 1, role: 'agent', text: 'Բարև։ Ինչո՞վ օգնեմ', cards: [{ type: 'purpose' }] }])
  })
})

describe('A3: a part', () => {
  it('reads the visitor\'s words into the fields card', () => {
    const { fields, kind } = parseFields('barev, deepal s07 2023, arjevi dzax fari apakin jardvel a', t, 'hy')
    expect(kind).toBe(101)
    expect(fields).toEqual({ make: 'Deepal', model: 'S07', year: '2023', part: 'Լուսարձակներ', side: 'Ձախ · առջև' })
  })

  it('the fields confirmed → the parts found, in stock first, at most three', () => {
    const found = searchParts({ make: 'Deepal', model: 'S07', year: '2023', part: 'Լուսարձակներ', side: 'Ձախ · առջև' }, 'hy')
    expect(found.map((p) => p.id)).toEqual([1])
    expect(searchParts({ make: '', model: '', year: '', part: 'կոճղակ', side: '' }, 'hy').length).toBeLessThanOrEqual(3)
  })

  it('a part not in stock is offered as a pre-order with the days (Q6)', () => {
    const s = newChat('hy')
    const out = reply(s, { action: { type: 'fields', fields: { make: 'Deepal', model: 'S07', year: '', part: 'լուսարձակ', side: 'աջ' } } }, t)
    expect(out[0]!.text).toContain('7–14')
    expect(out[0]!.cards).toEqual([{ type: 'parts', ids: [2] }])
  })

  it('goes from the purpose to the fields to the order through the conversation', async () => {
    const send = client()
    await send({})
    const a = await send({ action: { type: 'purpose', purpose: 'part' }, label: 'Պահեստամաս' })
    expect(a.messages.map((m) => m.role)).toEqual(['visitor', 'agent'])
    const b = await send({ text: 'Deepal S07 2023 առջևի ձախ լուսարձակ' })
    expect(b.messages[1]!.cards[0]!.type).toBe('fields')
    const c = await send({ action: { type: 'fields', fields: { make: 'Deepal', model: 'S07', year: '2023', part: 'Լուսարձակներ', side: 'Ձախ · առջև' } }, label: 'Ճիշտ է' })
    expect(c.messages[1]!.cards).toEqual([{ type: 'parts', ids: [1] }])
    const d = await send({ action: { type: 'order', part_id: 1 }, label: 'Պատվիրել' })
    expect(d.messages[1]!.cards).toEqual([{ type: 'order', part_id: 1 }])
    const { number } = await send.request()
    const e = await send({ action: { type: 'requested', number, kind: 'part_order' } })
    expect(e.messages).toHaveLength(1)
    expect(e.messages[0]!.cards).toEqual([{ type: 'done', number: 'H-0001', kind: 'part_order' }])
  })

  it('a request\'s number not made in this conversation is refused — never taken on the visitor\'s word (B-SITE-29)', async () => {
    const send = client()
    await send({})
    const e = await send({ action: { type: 'requested', number: 'H-0042', kind: 'question' } }).catch((x) => x)
    expect((e as AxiosError).response?.status).toBe(422)
  })
})

describe('A2: a car', () => {
  it('answers the budget, body and range with the cars\' cards and offers to compare', () => {
    const out = reply(newChat('hy'), { action: { type: 'choose', budget: '20', body: 'any', range: '400' } }, t)
    expect(out[0]!.cards![0]).toEqual({ type: 'cars', ids: [1, 3, 7] })
    expect(out[1]!.cards![0]!.type).toBe('chips')
  })
})

describe('A5: the misses', () => {
  it('tries differently twice, then the WhatsApp card with the conversation composed', () => {
    const s = newChat('hy')
    expect(reply(s, { text: 'chi ashxatum' }, t)[0]!.text).toBe(t('site.bot.miss1'))
    expect(reply(s, { text: 'en mece' }, t)[0]!.cards).toEqual([{ type: 'purpose' }])
    s.fields = { make: 'Deepal', model: 'S07', year: '2023', part: 'Լուսարձակներ', side: 'Ձախ · առջև' }
    const third = reply(s, { text: 'voch' }, t)[0]!
    expect(s.misses).toBe(3)
    expect(third.cards![0]!.type).toBe('whatsapp')
    expect((third.cards![0] as { text: string }).text).toBe(
      'Բարև։ Կայքի չատից եմ։\nՄեքենա՝ Deepal S07 2023\nՄաս՝ Լուսարձակներ\nԿողմ՝ Ձախ · առջև\nՓորձել եմ՝ բառերով\nՀայտ՝ —',
    )
  })

  it('a request made clears the misses and its number goes into the WhatsApp text', () => {
    const s = newChat('hy')
    s.misses = 2
    reply(s, { action: { type: 'requested', number: 'H-0003', kind: 'question' } }, t)
    expect(s.misses).toBe(0)
    expect(whatsappText(s, t)).toContain('Հայտ՝ H-0003')
  })
})

describe('A6, A7: the cap and the limits', () => {
  it('refuses a message over 1 000 characters on the composer', async () => {
    const send = client()
    const e = await send({ text: 'ա'.repeat(CHAT_LIMITS.chars + 1) }).catch((x) => x)
    expect((e as AxiosError).response?.status).toBe(422)
    expect((e as AxiosError<{ errors: Record<string, string[]> }>).response?.data.errors.text).toEqual(['Կարճացրեք՝ 1 000 նիշ։'])
  })

  it('past 30 messages a conversation answers with the cap\'s card', () => {
    const s = newChat('hy')
    s.count = CHAT_LIMITS.perConversation
    expect(reply(s, { text: 'barev' }, t)[0]!.cards).toEqual([{ type: 'cap' }])
  })

  it('over the month\'s cap the chat answers without the model (A6)', async () => {
    const send = client()
    await send({})
    fail = 'cap'
    const r = await send({ text: 'barev' })
    expect(r.capped).toBe(true)
    expect(r.messages.map((m) => m.cards)).toEqual([[], [{ type: 'cap' }]])
  })
})
