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
/** B-FEEDBACK-1: a just-changed row keeps its highlight this long, then fades over --motion-settle (--hold-highlight). */
export const HIGHLIGHT_HOLD = 2000
/** B-TOAST-2: how long a toast stays (--hold-toast-*); paused while hovered or focused. */
export const TOAST_HOLD = { success: 4000, info: 5000, warning: 8000, danger: 8000 } as const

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
