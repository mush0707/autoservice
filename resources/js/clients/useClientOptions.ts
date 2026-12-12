import { computed, onBeforeUnmount, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { AUTOCOMPLETE_DEBOUNCE } from '@/ui'
import type { ClientOption } from './types'

/**
 * A client picker's options (S2, C5 — B-WORK-15, B-CAR-7): the page's optional prop `clientOptions`, read on a partial reload
 * with `?client_q=` (no JSON API — AS-020 decision 9) — `AUTOCOMPLETE_DEBOUNCE` after the last key (B-AUTO-3), the URL kept
 * (B-BASE-13), a late answer to an older query never shown over a newer one (B-SEARCH-10). An empty query asks nothing.
 */
export function useClientOptions() {
  const page = usePage()
  const q = ref('')
  /** The query the options on the page answer; null while none was asked. */
  const answered = ref<string | null>(null)
  const loading = ref(false)
  let timer: ReturnType<typeof setTimeout> | null = null
  let seq = 0
  /** Only the answer to the text in the field now: a row of an older query is never offered (B-SEARCH-10). */
  const options = computed<ClientOption[]>(() => (q.value.trim() && answered.value === q.value.trim() ? ((page.props.clientOptions as ClientOption[] | undefined) ?? []) : []))

  function ask(text: string) {
    q.value = text
    if (timer) clearTimeout(timer)
    const query = text.trim()
    if (query !== answered.value) answered.value = null
    if (!query) {
      seq++
      answered.value = null
      loading.value = false
      return
    }
    loading.value = true
    timer = setTimeout(() => {
      const mine = ++seq
      const url = new URL(window.location.href)
      url.searchParams.set('client_q', query)
      router.visit(`${url.pathname}${url.search}`, {
        only: ['clientOptions'],
        preserveState: true,
        preserveScroll: true,
        preserveUrl: true,
        replace: true,
        onSuccess: () => {
          if (mine === seq) answered.value = query
        },
        onFinish: () => {
          if (mine === seq) loading.value = false
        },
      })
    }, AUTOCOMPLETE_DEBOUNCE)
  }
  function clear() {
    ask('')
  }
  onBeforeUnmount(() => timer && clearTimeout(timer))
  return { q, options, loading, answered, ask, clear }
}
