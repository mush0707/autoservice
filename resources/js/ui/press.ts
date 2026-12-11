import type { Directive } from 'vue'
import { MOTION, prefersReducedMotion } from './motion'

/**
 * `v-press` — the press effect (B-PRESS-*). The element gets `is-pressed` while a pointer or Enter / Space holds it,
 * and keeps it at least `--motion-press` so a quick tap is still seen; the CSS of resources/css/motion.css draws it:
 *   v-press          a scale to 0.97 (buttons, icon buttons, tiles, chips)            B-PRESS-1
 *   v-press.tint     a tint, no scale (table rows, tree rows, list items, menu items)  B-PRESS-2
 * A disabled or busy element is not pressed (B-PRESS-6). Under reduced motion the class still comes (the tint /
 * the pressed colour stays: it is a state, not a motion), only the scale's transition is gone (B-MOTION-12).
 */

const PRESSED = 'is-pressed'
const MIN_HOLD = MOTION.press

interface PressState {
  down: number
  timer: ReturnType<typeof setTimeout> | null
  off: () => void
}
const states = new WeakMap<HTMLElement, PressState>()

/** Is the element able to be pressed now? */
export function pressable(el: HTMLElement): boolean {
  return !(el as HTMLButtonElement).disabled && el.getAttribute('aria-disabled') !== 'true' && el.getAttribute('aria-busy') !== 'true'
}

/** How long the pressed class must still stay after release, so the press is seen (B-PRESS-3). */
export function holdLeft(downAt: number, now: number, min = MIN_HOLD): number {
  return Math.max(0, min - (now - downAt))
}

function bind(el: HTMLElement, tint: boolean) {
  el.classList.add(tint ? 'tb-press-tint' : 'tb-press')
  const st: PressState = { down: 0, timer: null, off: () => {} }
  const press = () => {
    if (!pressable(el)) return
    if (st.timer) clearTimeout(st.timer)
    st.timer = null
    st.down = Date.now()
    el.classList.add(PRESSED)
  }
  const release = () => {
    if (!el.classList.contains(PRESSED)) return
    const left = prefersReducedMotion() ? 0 : holdLeft(st.down, Date.now())
    if (st.timer) clearTimeout(st.timer)
    st.timer = setTimeout(() => {
      el.classList.remove(PRESSED)
      st.timer = null
    }, left)
  }
  const onDown = (e: PointerEvent) => {
    if (e.button === 0) press()
  }
  const onKeyDown = (e: KeyboardEvent) => {
    // Keyboard activation shows the same press (B-PRESS-5); a held key repeats nothing.
    if ((e.key === 'Enter' || e.key === ' ') && !e.repeat && e.target === el) press()
  }
  const onKeyUp = (e: KeyboardEvent) => {
    if (e.key === 'Enter' || e.key === ' ') release()
  }
  el.addEventListener('pointerdown', onDown)
  el.addEventListener('pointerup', release)
  el.addEventListener('pointerleave', release)
  el.addEventListener('pointercancel', release)
  el.addEventListener('keydown', onKeyDown)
  el.addEventListener('keyup', onKeyUp)
  el.addEventListener('blur', release)
  st.off = () => {
    el.removeEventListener('pointerdown', onDown)
    el.removeEventListener('pointerup', release)
    el.removeEventListener('pointerleave', release)
    el.removeEventListener('pointercancel', release)
    el.removeEventListener('keydown', onKeyDown)
    el.removeEventListener('keyup', onKeyUp)
    el.removeEventListener('blur', release)
    if (st.timer) clearTimeout(st.timer)
  }
  states.set(el, st)
}

export const vPress: Directive<HTMLElement, unknown> = {
  mounted(el, binding) {
    if (binding.value === false) return
    bind(el, !!binding.modifiers.tint)
  },
  unmounted(el) {
    states.get(el)?.off()
    states.delete(el)
  },
}
