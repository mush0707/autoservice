/**
 * The motion law in JS (program/design/behaviours.md § Tokens, B-MOTION-*): the same durations as the CSS
 * variables of resources/css/motion.css, for the few timings that live in script (the press before a navigation,
 * the skeleton's delay, the highlight of a changed row). A page never writes its own milliseconds.
 */

export const MOTION = {
  /** --motion-instant: a state that must not move (a number, a focus ring). */
  instant: 0,
  /** --motion-press: the press-in of v-press. */
  press: 80,
  /** --motion-fast: every exit, small controls, dropdown / menu / tooltip entry, hover, the press release. */
  fast: 120,
  /** --motion-base: local entries — tabs' content, a row, a chip group, a toast, the segmented pill. */
  base: 200,
  /** --motion-slow: an overlay's entry — modal, side panel, the phone filter sheet. */
  slow: 220,
  /** --motion-settle: the fade-out of a success highlight; the ceiling of any one transition (B-MOTION-1). */
  settle: 300,
} as const

/** The ceiling of a single non-repeating transition on a working screen (B-MOTION-1). */
export const MOTION_CEILING = MOTION.settle
/** B-PRESS-4 / G-UX-13: a choice that navigates shows its pressed state this long first (--delay-navigation). */
export const PRESS_BEFORE_NAVIGATE = 150
/** B-STATE-4: a skeleton or a spinner appears only when the wait lasts longer than this (--delay-loading). */
export const SKELETON_DELAY = 200
/** B-FEEDBACK-2: a just-changed row keeps its highlight this long, then fades over --motion-settle (--hold-highlight). */
export const HIGHLIGHT_HOLD = 2000
/** B-TOAST-2: how long a toast stays (--hold-toast-*); paused while hovered or focused. */
export const TOAST_HOLD = { success: 4000, info: 5000, warning: 8000, danger: 8000 } as const

/** B-SEARCH-4: a search is sent this long after the last key (--wait-search). */
export const SEARCH_DEBOUNCE = 300
/** B-AUTO-3: an autocomplete asks the server this long after the last key. */
export const AUTOCOMPLETE_DEBOUNCE = 200
/** «Պատճենված է» stays on a copied code this long. */
export const COPIED_HOLD = 1500
/** B-FILTER-20: the phone sheet's result count is asked this long after the last change (--wait-count). */
export const COUNT_DEBOUNCE = 250
/** B-TOAST-2: a toast given back after a hover / focus pause stays at least this long (--wait-toast-resume). */
export const TOAST_RESUME_MIN = 1000
/** The easings of motion.css for script-driven animations (Web Animations): `--ease-enter`, `--ease-exit`. */
export const EASE = { standard: 'cubic-bezier(0.2, 0, 0.2, 1)', enter: 'cubic-bezier(0.16, 1, 0.3, 1)', exit: 'cubic-bezier(0.4, 0, 1, 1)' } as const

/** `prefers-reduced-motion: reduce` (B-MOTION-12). Safe where matchMedia is missing (tests, SSR). */
export function prefersReducedMotion(): boolean {
  return typeof window !== 'undefined' && typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches
}

/** A duration as the law allows it now: 0 under reduced motion, never above the ceiling. */
export function motionMs(ms: number, reduced = prefersReducedMotion()): number {
  if (reduced) return 0
  return Math.max(0, Math.min(ms, MOTION_CEILING))
}

/** Waits `ms` (0 under reduced motion) — the press before a navigation (G-UX-13, B-PRESS-4). */
export function afterPress(fn: () => void, ms = PRESS_BEFORE_NAVIGATE, reduced = prefersReducedMotion()): () => void {
  if (reduced || ms <= 0) {
    fn()
    return () => {}
  }
  const id = setTimeout(fn, ms)
  return () => clearTimeout(id)
}

/**
 * Keeps `el` drawn as chosen (`is-chosen`, the pressed look) until the navigation starts, so the person sees what was
 * pressed for the whole wait (G-UX-13, B-PRESS-4). The class leaves after the wait (the new page replaces the element).
 */
export function holdChosen(el: Element | null | undefined, ms = PRESS_BEFORE_NAVIGATE, reduced = prefersReducedMotion()): void {
  if (!el || reduced || ms <= 0) return
  el.classList.add('is-chosen')
  setTimeout(() => el.classList.remove('is-chosen'), ms + MOTION.fast)
}

/** A script-driven fade for an element Vue cannot animate by class (a row the person created / removed — B-ROW-7, -8). */
export function fade(el: Element, dir: 'in' | 'out', done: () => void): void {
  const ms = motionMs(dir === 'in' ? MOTION.base : MOTION.fast)
  const anim = (el as HTMLElement).animate
  if (!ms || typeof anim !== 'function') return done()
  const a = (el as HTMLElement).animate([{ opacity: dir === 'in' ? 0 : 1 }, { opacity: dir === 'in' ? 1 : 0 }], {
    duration: ms,
    easing: dir === 'in' ? EASE.enter : EASE.exit,
  })
  a.onfinish = done
  a.oncancel = done
}

/** The tabs' content arriving: a fade and 4 px up, without remounting it (B-TABS-6). */
export function arrive(el: Element | null | undefined): void {
  const ms = motionMs(MOTION.base)
  if (!el || !ms || typeof (el as HTMLElement).animate !== 'function') return
  ;(el as HTMLElement).animate([{ opacity: 0, transform: 'translateY(4px)' }, { opacity: 1, transform: 'none' }], { duration: ms, easing: EASE.enter })
}
