/**
 * The overlay stack (B-LAYER-1…3, B-BASE-9, -10): every window and popover over the page registers here, so that
 * Escape closes only the uppermost one, Tab stays inside the uppermost trapping one, the page's scroll is locked
 * while a window is open, and focus goes back to the opener (or its nearest survivor) on close.
 * The limit B-MODAL-10: a modal never opens another modal — the only layer allowed above a modal is a confirm.
 */

export type LayerKind = 'modal' | 'panel' | 'sheet' | 'confirm' | 'popover'

export interface Layer {
  id: number
  kind: LayerKind
  /** Escape / an outside press: asks the layer to close (it may refuse — a busy confirm, a dirty form's guard). */
  dismiss: () => void
  /** The element Tab is kept in (windows only; popovers do not trap). */
  panel: () => HTMLElement | null
  /** Where focus returns on close. */
  opener: HTMLElement | null
}

const WINDOW_KINDS: readonly LayerKind[] = ['modal', 'panel', 'sheet', 'confirm']

/**
 * May a layer of `kind` open above the current stack? A popover opens anywhere; a confirm opens anywhere;
 * a window (modal / panel / sheet) never opens above another window (B-MODAL-10, B-DRAWER-*).
 */
export function canStack(stack: readonly Pick<Layer, 'kind'>[], kind: LayerKind): boolean {
  if (kind === 'popover' || kind === 'confirm') return true
  return !stack.some((l) => l.kind === 'modal' || l.kind === 'panel' || l.kind === 'sheet')
}

/** The page's scroll is locked while any window (not a popover) is open. */
export function locksScroll(stack: readonly Pick<Layer, 'kind'>[]): boolean {
  return stack.some((l) => WINDOW_KINDS.includes(l.kind))
}

const FOCUSABLE =
  'a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])'

/** The focusable elements inside `root`, in document order, visible ones only when layout is known. */
export function focusables(root: HTMLElement): HTMLElement[] {
  // a hidden control (`d-none` on a phone) is no end of the trap; without a layout (tests) every control counts
  const layout = root.getClientRects().length > 0
  return [...root.querySelectorAll<HTMLElement>(FOCUSABLE)].filter(
    (el) => !el.closest('[inert]') && el.getAttribute('aria-hidden') !== 'true' && (!layout || el.getClientRects().length > 0),
  )
}

let seq = 0
const stack: Layer[] = []
let listening = false

function top(): Layer | undefined {
  return stack[stack.length - 1]
}

function onKey(e: KeyboardEvent) {
  const layer = top()
  if (!layer) return
  if (e.key === 'Escape') {
    // One press closes one layer (B-BASE-9); nothing under it hears the key.
    e.stopImmediatePropagation()
    e.preventDefault()
    layer.dismiss()
    return
  }
  if (e.key !== 'Tab') return
  // Tab stays in the uppermost window, also while a popover is open inside it (B-LAYER-2)
  const win = [...stack].reverse().find((l) => l.kind !== 'popover')
  if (!win) return
  const panel = win.panel()
  if (!panel) return
  const items = focusables(panel)
  if (!items.length) {
    e.preventDefault()
    panel.focus()
    return
  }
  const first = items[0]!
  const last = items[items.length - 1]!
  const active = document.activeElement as HTMLElement | null
  if (e.shiftKey && (active === first || !panel.contains(active))) {
    e.preventDefault()
    last.focus()
  } else if (!e.shiftKey && (active === last || !panel.contains(active))) {
    e.preventDefault()
    first.focus()
  }
}

function sync() {
  if (typeof document === 'undefined') return
  const lock = locksScroll(stack)
  document.body.classList.toggle('modal-open', lock)
  document.body.style.overflow = lock ? 'hidden' : ''
  if (stack.length && !listening) {
    document.addEventListener('keydown', onKey, true)
    listening = true
  } else if (!stack.length && listening) {
    document.removeEventListener('keydown', onKey, true)
    listening = false
  }
}

/** Opens a layer; returns its id. In development, a window over a window is reported (B-MODAL-10). */
export function pushLayer(kind: LayerKind, dismiss: () => void, panel: () => HTMLElement | null = () => null): number {
  if (!canStack(stack, kind) && import.meta.env?.DEV) {
    console.warn(`[kit] B-MODAL-10: a ${kind} opened above another window; use a confirm or replace the window's body`)
  }
  const opener = typeof document !== 'undefined' ? (document.activeElement as HTMLElement | null) : null
  const layer: Layer = { id: ++seq, kind, dismiss, panel, opener: opener && opener !== document.body ? opener : null }
  stack.push(layer)
  sync()
  return layer.id
}

/**
 * Closes a layer: focus goes back to its opener; when the opener is gone (a deleted row), to `fallback`,
 * else to the page's main heading (B-BASE-10). `restoreFocus: false` when the close itself navigates.
 */
export function popLayer(id: number, opts: { restoreFocus?: boolean; fallback?: HTMLElement | null } = {}): void {
  const i = stack.findIndex((l) => l.id === id)
  if (i < 0) return
  const [layer] = stack.splice(i, 1)
  sync()
  if (opts.restoreFocus === false || !layer) return
  const under = [...stack].reverse().find((l) => l.kind !== 'popover')?.panel() ?? null
  const target =
    layer.opener && layer.opener.isConnected
      ? layer.opener
      : (opts.fallback ?? under ?? document.querySelector<HTMLElement>('main h1, .page-title, main'))
  if (target && typeof target.focus === 'function') {
    if (!target.hasAttribute('tabindex') && !target.matches('a,button,input,select,textarea')) target.setAttribute('tabindex', '-1')
    target.focus({ preventScroll: true })
  }
}

/** Is this layer the uppermost one (its keys and outside presses are its own)? */
export function isTopLayer(id: number): boolean {
  return top()?.id === id
}

/** The kinds open now, bottom first (tests). */
export function openLayers(): LayerKind[] {
  return stack.map((l) => l.kind)
}

/** Tests only: forget every layer. */
export function resetLayers(): void {
  stack.splice(0, stack.length)
  sync()
}
