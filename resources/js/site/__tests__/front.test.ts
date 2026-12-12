/** The site's small front logic (AS-024): addresses in a language (B-SITE-1), money, Russian's fallback (B-SITE-5), the
 *  device widths (B-SITE-6), the chat's lost message and its retry (B-SITE-32). */
import { beforeEach, describe, expect, it } from 'vitest'
import { localePath, money, switchLocalePath, tx } from '../format'
import { deviceOf } from '../useSite'
import { api, http } from '../api'
import { act, chat, openChat, resetChat, retry, say } from '../chat/store'
import { MOCK_DELAY } from '../api/mock/adapter'

describe('format', () => {
  it('writes the address in the page\'s language and keeps the page on «ՀԱՅ / РУС»', () => {
    expect(localePath('/', 'ru')).toBe('/ru')
    expect(localePath('/cars', 'ru')).toBe('/ru/cars')
    expect(localePath('/cars', 'hy')).toBe('/cars')
    expect(switchLocalePath('/ru/cars?make=1', 'hy')).toBe('/cars?make=1')
    expect(switchLocalePath('/parts/3', 'ru')).toBe('/ru/parts/3')
    expect(switchLocalePath('/ru', 'hy')).toBe('/')
    expect(switchLocalePath('/rules', 'ru')).toBe('/ru/rules')
  })

  it('writes drams with no-break spaces and falls back to Armenian', () => {
    expect(money(16_900_000)).toBe('16 900 000 ֏')
    expect(tx({ hy: 'Բամպեր', ru: null }, 'ru')).toBe('Բամպեր')
    expect(tx({ hy: 'Ֆիլտր', ru: 'Фильтр' }, 'ru')).toBe('Фильтр')
  })

  it('takes B-BASE-1\'s widths', () => {
    expect([390, 599, 600, 1099, 1100, 1440].map(deviceOf)).toEqual(['m', 'm', 't', 't', 'd', 'd'])
  })
})

describe('the chat\'s store', () => {
  beforeEach(() => {
    resetChat()
    sessionStorage.clear()
  })

  it('opens with the first question, once', async () => {
    void MOCK_DELAY
    openChat()
    await waitFor(() => chat.messages.length > 0)
    expect(chat.messages[0]!.text).toBe('Բարև։ Ինչո՞վ օգնեմ')
  })

  it('keeps a lost message marked, and sends it again without a second copy', async () => {
    const real = http.defaults.adapter
    http.defaults.adapter = () => Promise.reject(Object.assign(new Error('Network Error'), { isAxiosError: true }))
    await say('barev')
    expect(chat.failed).toEqual({ text: 'barev' })
    expect(chat.messages.map((m) => [m.role, m.text, m.id < 0])).toEqual([['visitor', 'barev', true]])
    http.defaults.adapter = real
    await retry()
    expect(chat.failed).toBeNull()
    expect(chat.messages.filter((m) => m.text === 'barev')).toHaveLength(1)
    expect(chat.messages.every((m) => m.id > 0)).toBe(true)
  })

  it('a press shows its label on the visitor\'s side; a request\'s number does not', async () => {
    await act({ type: 'purpose', purpose: 'part' }, 'Պահեստամաս')
    expect(chat.messages.at(-2)).toMatchObject({ role: 'visitor', text: 'Պահեստամաս' })
    const r = await api.requests.create({ kind: 'question', name: '', phone: '091 234 567', conversation_id: chat.conversation })
    await act({ type: 'requested', number: r.number, kind: 'question' })
    expect(chat.messages.at(-1)!.cards).toEqual([{ type: 'done', number: r.number, kind: 'question' }])
    expect(chat.messages.at(-2)!.role).toBe('agent')
  })
})

async function waitFor(ok: () => boolean) {
  for (let i = 0; i < 100 && !ok(); i++) await new Promise((r) => setTimeout(r, MOCK_DELAY / 10))
}
