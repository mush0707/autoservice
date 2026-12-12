/** The toasts' law (B-TOAST-*), kept apart from the store so it is tested alone. */

export type ToastKind = 'success' | 'info' | 'warning' | 'danger'
/** B-TOAST-10: one action a toast may carry — the thing just made («Բացել վաճառքը»); pressing it runs it and closes the toast. */
export interface ToastAction { label: string; run: () => void }
export interface Toast { id: number; kind: ToastKind; title: string; text?: string; timeout: number; rev: number; action?: ToastAction }

/** B-TOAST-4: at most this many toasts in view; never two of one kind. */
export const MAX_TOASTS = 3

/**
 * Adds a toast: one of the same kind is replaced in place (its slot kept, its content and timer renewed —
 * B-TOAST-9, no second slide-in); else it joins at the end and the oldest leaves when more than three would stand.
 */
export function addToast(list: readonly Toast[], t: Omit<Toast, 'rev'>): Toast[] {
  const same = list.findIndex((x) => x.kind === t.kind)
  if (same >= 0) {
    const old = list[same]!
    const out = [...list]
    out[same] = { ...t, id: old.id, rev: old.rev + 1 }
    return out
  }
  const out = [...list, { ...t, rev: 0 }]
  return out.length > MAX_TOASTS ? out.slice(out.length - MAX_TOASTS) : out
}
