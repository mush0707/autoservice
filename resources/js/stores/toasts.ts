import { defineStore } from 'pinia'
import { ref } from 'vue'
import { TOAST_HOLD, TOAST_RESUME_MIN } from '@/ui/motion'
import { addToast, type Toast, type ToastAction, type ToastKind } from '@/ui/logic/toasts'

export type { Toast, ToastAction, ToastKind }

let seq = 0

/**
 * The toasts (B-TOAST-*): one per kind, at most three; a new one of the same kind replaces the old in its slot.
 * Each stays its kind's hold (success 4 s, info 5 s, warning / danger 8 s), paused while hovered or focused.
 * A toast is never the only place of an error the person must act on (B-TOAST-3) — that stays on its field.
 */
export const useToasts = defineStore('toasts', () => {
  const items = ref<Toast[]>([])
  const timers = new Map<number, { t: ReturnType<typeof setTimeout> | null; left: number; at: number }>()

  function clear(id: number) {
    const x = timers.get(id)
    if (x?.t) clearTimeout(x.t)
    timers.delete(id)
  }
  function arm(id: number, ms: number) {
    clear(id)
    if (ms <= 0) return
    timers.set(id, { t: setTimeout(() => dismiss(id), ms), left: ms, at: Date.now() })
  }
  function dismiss(id: number) {
    clear(id)
    items.value = items.value.filter((t) => t.id !== id)
  }
  function show(kind: ToastKind, title: string, text?: string, timeout: number = TOAST_HOLD[kind], action?: ToastAction) {
    const before = new Set(items.value.map((t) => t.id))
    items.value = addToast(items.value, { id: ++seq, kind, title, text, timeout, action })
    // the oldest pushed out loses its timer; the shown one (new or renewed) gets a fresh one
    for (const id of before) if (!items.value.some((t) => t.id === id)) clear(id)
    const shown = items.value.find((t) => t.kind === kind)!
    arm(shown.id, timeout)
    return shown.id
  }
  /** B-TOAST-10: a toast with one action (the thing just made — «Բացել վաճառքը»), its kind's hold. */
  function withAction(kind: ToastKind, title: string, action: ToastAction, text?: string) {
    return show(kind, title, text, TOAST_HOLD[kind], action)
  }
  /** B-TOAST-10: the action runs and its toast goes. */
  function act(id: number) {
    const x = items.value.find((t) => t.id === id)
    dismiss(id)
    x?.action?.run()
  }
  /** Hover / focus holds a toast; leaving gives it back the time it had left. */
  function pause(id: number) {
    const x = timers.get(id)
    if (!x?.t) return
    clearTimeout(x.t)
    timers.set(id, { t: null, left: Math.max(0, x.left - (Date.now() - x.at)), at: Date.now() })
  }
  function resume(id: number) {
    const x = timers.get(id)
    if (!x || x.t) return
    arm(id, Math.max(TOAST_RESUME_MIN, x.left))
  }
  return { items, show, withAction, act, dismiss, pause, resume }
})
