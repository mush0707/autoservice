import { onBeforeUnmount, ref } from 'vue'
import { router } from '@inertiajs/vue3'

/**
 * A list page's data states from its own GET visits (a filter, a page, a retry — B-STATE-*): `loading` while one is on
 * its way (the table keeps its rows and shows its local sign — B-TABLE-9), `error` when it failed (a dead network or the
 * server's error page): the rows stay with «Կրկին փորձել», or the error state when there are none (B-STATE-6, -7).
 * A form's POST / PUT is the form's own (its fields carry the errors), never counted here.
 */
export function useVisitState(path: string) {
  const loading = ref(false)
  const error = ref(false)
  const ours = (url: URL | string, method: string) => method === 'get' && new URL(String(url), window.location.href).pathname === path
  const offs = [
    router.on('start', (e) => {
      if (!ours(e.detail.visit.url, e.detail.visit.method)) return
      loading.value = true
      error.value = false
    }),
    router.on('finish', (e) => {
      if (ours(e.detail.visit.url, e.detail.visit.method)) loading.value = false
    }),
    router.on('networkError', (e) => {
      error.value = true
      e.preventDefault()
    }),
    router.on('httpException', (e) => {
      error.value = true
      e.preventDefault()
    }),
  ]
  onBeforeUnmount(() => offs.forEach((off) => off()))
  function retry() {
    error.value = false
    router.reload()
  }
  return { loading, error, retry }
}

/** An action (POST / PUT / DELETE) as a promise for the multi-step forms (C1's kinds): resolves on success, rejects with
 *  the field errors; the page keeps its state and scroll. */
export function send(method: 'post' | 'put' | 'delete', url: string, data: Record<string, unknown> = {}): Promise<void> {
  return new Promise((resolve, reject) => {
    router.visit(url, {
      method,
      data: data as never,
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => resolve(),
      onError: (errors) => reject(errors),
      onCancel: () => reject({}),
    })
  })
}
