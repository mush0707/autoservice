import { defineStore } from 'pinia'
import { ref } from 'vue'

export type ToastKind = 'success' | 'info' | 'warning' | 'danger'
export interface Toast { id: number; kind: ToastKind; title: string; text?: string; timeout: number }

let seq = 0

export const useToasts = defineStore('toasts', () => {
  const items = ref<Toast[]>([])
  function dismiss(id: number) {
    items.value = items.value.filter((t) => t.id !== id)
  }
  /** A danger toast stays until closed; the others leave after 5 s. */
  function show(kind: ToastKind, title: string, text?: string, timeout = kind === 'danger' ? 0 : 5000) {
    const id = ++seq
    items.value.push({ id, kind, title, text, timeout })
    if (timeout > 0) setTimeout(() => dismiss(id), timeout)
    return id
  }
  return { items, show, dismiss }
})
