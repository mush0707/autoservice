import { onBeforeUnmount, ref } from 'vue'
import { HIGHLIGHT_HOLD, MOTION, prefersReducedMotion } from './motion'

export type FlashPhase = 'on' | 'out'

/**
 * The success highlight of a just-changed row or value (B-FEEDBACK-1, -2): on at once after the server confirmed, held
 * 2 s, then faded over --motion-settle; a second change of the same key restarts it (B-FEEDBACK-2). Under reduced
 * motion it is held as long and then gone at once (B-MOTION-12). Only for the person's own confirmed change — never
 * for a background refresh (B-NUMBER-4).
 */
export function useFlash() {
  const phase = ref<Record<string, FlashPhase>>({})
  const timers = new Map<string, ReturnType<typeof setTimeout>[]>()
  function stop(key: string) {
    timers.get(key)?.forEach(clearTimeout)
    timers.delete(key)
  }
  function set(key: string, p: FlashPhase | null) {
    const next = { ...phase.value }
    if (p) next[key] = p
    else delete next[key]
    phase.value = next
  }
  function flash(keys: readonly (string | number)[]) {
    for (const k of keys.map(String)) {
      stop(k)
      set(k, 'on')
      const fade = prefersReducedMotion() ? 0 : MOTION.settle
      timers.set(k, [setTimeout(() => set(k, 'out'), HIGHLIGHT_HOLD), setTimeout(() => (set(k, null), stop(k)), HIGHLIGHT_HOLD + fade)])
    }
  }
  /** The class of a key now: `tb-flash` (held), `tb-flash-out` (fading), or none. */
  function cls(key: string | number): string | undefined {
    const p = phase.value[String(key)]
    return p === 'on' ? 'tb-flash' : p === 'out' ? 'tb-flash-out' : undefined
  }
  onBeforeUnmount(() => [...timers.keys()].forEach(stop))
  return { phase, flash, cls }
}
