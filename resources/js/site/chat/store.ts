/**
 * The assistant's chat on the site (A1–A8, B-SITE-25…36): one conversation a visit, kept across the site's pages (the
 * layout is persistent). Every turn goes through `api.chat.send` — the server's contract; the mock answers it now.
 */
import { reactive } from 'vue'
import { api, fieldErrors } from '../api'
import type { ChatAction, ChatMessage } from '../api/types'
import { CHAT_LIMITS } from '../api/mock/chat'

const KEY = 'site.chat'

interface Saved {
  conversation: string | null
  messages: ChatMessage[]
  misses: number
  capped: boolean
}

function restore(): Saved {
  try {
    const s = JSON.parse(sessionStorage.getItem(KEY) ?? 'null') as Saved | null
    if (s && Array.isArray(s.messages)) return s
  } catch {
    /* a fresh conversation */
  }
  return { conversation: null, messages: [], misses: 0, capped: false }
}

export const chat = reactive({
  ...restore(),
  open: false,
  /** the phone's opening (P1m): the dealer's welcome and «Դիտել կայքը» */
  intro: false,
  pending: false,
  unread: 0,
  /** the visitor's words that did not go (no connection) — kept to send again */
  failed: null as null | { text?: string; action?: ChatAction; label?: string },
  /** a refusal of the server on the composer (A7) */
  error: '',
})

function persist() {
  try {
    sessionStorage.setItem(KEY, JSON.stringify({ conversation: chat.conversation, messages: chat.messages, misses: chat.misses, capped: chat.capped }))
  } catch {
    /* kept for this page only */
  }
}

let nextLocal = -1

let inFlight: Promise<void> = Promise.resolve()

function turn(message: { text?: string; action?: ChatAction; label?: string }): Promise<void> {
  if (chat.pending) return inFlight
  inFlight = send(message)
  return inFlight
}

async function send(message: { text?: string; action?: ChatAction; label?: string }) {
  chat.pending = true
  chat.failed = null
  chat.error = ''
  try {
    const r = await api.chat.send(chat.conversation, message)
    chat.conversation = r.conversation
    chat.misses = r.misses
    chat.capped = r.capped
    chat.messages.push(...r.messages)
    if (!chat.open) chat.unread += r.messages.filter((m) => m.role === 'agent').length
    persist()
  } catch (e) {
    const errors = fieldErrors(e)
    if (errors?.text) chat.error = errors.text
    else {
      chat.failed = message
      // the visitor's words stay on the screen, marked «Չուղարկվեց» (the design's c-err)
      if (message.text || message.label) chat.messages.push({ id: nextLocal--, role: 'visitor', text: message.text ?? message.label ?? '', cards: [] })
    }
  } finally {
    chat.pending = false
  }
}

/** Opens the chat; the first opening asks «Ինչո՞վ օգնեմ» (A1). */
export function openChat(first?: { action: ChatAction; label: string }) {
  chat.open = true
  chat.unread = 0
  if (first) void startThen(first)
  // the phone's opening (P1m) asks its own question; the conversation starts with the visitor's choice
  else if (!chat.messages.length && !chat.intro) void turn({})
}

async function startThen(first: { action: ChatAction; label: string }) {
  // a press made while an answer is awaited waits for it, never dropped
  await inFlight
  if (!chat.messages.length) await turn({})
  await turn(first)
}

export function closeChat() {
  chat.open = false
  chat.intro = false
}

/** A7: the composer refuses a message over the limit before it leaves (the server refuses it too). */
export function tooLong(text: string): boolean {
  return text.length > CHAT_LIMITS.chars
}

export function say(text: string) {
  const v = text.trim()
  if (!v || tooLong(v)) return
  return turn({ text: v })
}

/** A chip or a card's button: `label` is what the visitor's side of the chat shows. */
export function act(action: ChatAction, label?: string) {
  return turn({ action, label })
}

/** Sends again what did not go, without a second copy on the screen. */
export function retry() {
  const m = chat.failed
  if (!m) return
  const last = chat.messages[chat.messages.length - 1]
  if (last && last.id < 0) chat.messages.pop()
  return turn(m)
}

/** For the tests: a fresh conversation. */
export function resetChat() {
  Object.assign(chat, { conversation: null, messages: [], misses: 0, capped: false, open: false, intro: false, pending: false, unread: 0, failed: null, error: '' })
  try {
    sessionStorage.removeItem(KEY)
  } catch {
    /* nothing kept */
  }
}
