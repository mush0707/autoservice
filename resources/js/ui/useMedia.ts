import { onBeforeUnmount, ref } from 'vue'

/** A media query as a live boolean (the phone's sheet vs the web's inline bar — B-FILTER-17). */
export function useMedia(query: string) {
  const mq = typeof window !== 'undefined' && typeof window.matchMedia === 'function' ? window.matchMedia(query) : null
  const matches = ref(mq?.matches ?? false)
  const on = (e: MediaQueryListEvent) => (matches.value = e.matches)
  mq?.addEventListener?.('change', on)
  onBeforeUnmount(() => mq?.removeEventListener?.('change', on))
  return matches
}

/** PX-23's widths: phone < 600, tablet 600–1099, desktop ≥ 1100 (B-BASE-1). */
export const PHONE = '(max-width: 599.98px)'
export const TABLET = '(min-width: 600px) and (max-width: 1099.98px)'
