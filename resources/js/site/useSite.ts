import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch, type Ref, type WatchSource } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'
import { SKELETON_DELAY } from '@/ui/motion'
import type { I18nText, Settings, SiteLocale } from './api/types'
import { api, goneData, isGone, isNotFound } from './api'
import { localePath, tx } from './format'

/** The page's language (B-SITE-1) and the helpers every site component uses. */
export function useSite() {
  const page = usePage<{ locale?: SiteLocale }>()
  const locale = computed<SiteLocale>(() => (String(page.props.locale) === 'ru' ? 'ru' : 'hy'))
  const { t, tm, rt } = useI18n()
  return {
    locale,
    t,
    /** an array of texts (ticks, steps) in the visitor's language */
    list: (key: string) => (tm(key) as unknown[]).map((x) => rt(x as never)),
    href: (path: string) => localePath(path, locale.value),
    tx: (text: I18nText | null | undefined) => tx(text, locale.value),
  }
}

export type LoadState = 'idle' | 'loading' | 'ready' | 'error' | 'gone' | 'missing'

/**
 * A page's read through the client layer (B-SITE-4): the skeleton only after `--delay-loading` (B-STATE-4, B-MOTION-22);
 * a failure is the offline state with the phone (P10); 410 is `gone` with its body (P3, P5); 404 `missing`.
 */
export function useLoad<T, G = unknown>(fn: () => Promise<T>, deps: WatchSource[] = []) {
  const data = shallowRef<T | null>(null) as Ref<T | null>
  const gone = shallowRef<G | null>(null) as Ref<G | null>
  const state = ref<LoadState>('idle')
  const slow = ref(false)
  let seq = 0
  async function load() {
    const my = ++seq
    state.value = 'loading'
    slow.value = false
    const timer = setTimeout(() => (slow.value = true), SKELETON_DELAY)
    try {
      const v = await fn()
      if (my !== seq) return
      data.value = v
      state.value = 'ready'
    } catch (e) {
      if (my !== seq) return
      if (isGone(e)) {
        gone.value = goneData<G>(e)
        state.value = 'gone'
      } else state.value = isNotFound(e) ? 'missing' : 'error'
    } finally {
      clearTimeout(timer)
    }
  }
  onMounted(load)
  if (deps.length) watch(deps, load)
  return { data, gone, state, slow, reload: load }
}

const settings = shallowRef<Settings | null>(null)
/** The site's settings (name, phone, WhatsApp, address, hours, the map's point), read once a visit. */
export function useSettings() {
  if (!settings.value) api.settings.get().then((s) => (settings.value = s)).catch(() => {})
  return settings
}

export type Device = 'd' | 't' | 'm'
/** B-BASE-1's widths: phone < 600, tablet 600–1099, desktop ≥ 1100 px. */
export function deviceOf(width: number): Device {
  return width < 600 ? 'm' : width < 1100 ? 't' : 'd'
}

function media(query: string, onChange: (m: boolean) => void): () => void {
  if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') return () => {}
  const mq = window.matchMedia(query)
  onChange(mq.matches)
  const h = (e: MediaQueryListEvent) => onChange(e.matches)
  mq.addEventListener?.('change', h)
  return () => mq.removeEventListener?.('change', h)
}

/** The device by width, the system's dark theme and reduced motion — the site follows the visitor's system (B-SITE-6). */
export function useEnvironment() {
  const device = ref<Device>(typeof window === 'undefined' ? 'd' : deviceOf(window.innerWidth))
  const dark = ref(false)
  const reduced = ref(false)
  const offs: (() => void)[] = []
  onMounted(() => {
    offs.push(media('(max-width: 599.98px)', () => (device.value = deviceOf(window.innerWidth))))
    offs.push(media('(max-width: 1099.98px)', () => (device.value = deviceOf(window.innerWidth))))
    offs.push(media('(prefers-color-scheme: dark)', (m) => (dark.value = m)))
    offs.push(media('(prefers-reduced-motion: reduce)', (m) => (reduced.value = m)))
  })
  onBeforeUnmount(() => offs.forEach((f) => f()))
  return { device, dark, reduced }
}

/** Once a visit (B-SITE-10): the entrance, the phone's chat opening. */
export function onceThisVisit(key: string): boolean {
  try {
    if (sessionStorage.getItem(key)) return false
    sessionStorage.setItem(key, '1')
    return true
  } catch {
    return true
  }
}
export function seenThisVisit(key: string): boolean {
  try {
    return !!sessionStorage.getItem(key)
  } catch {
    return false
  }
}
