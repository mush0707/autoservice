import { router } from '@inertiajs/vue3'

/**
 * One optional prop of the page read on a partial reload with its query (no JSON API — AS-020 decision 9): the URL kept
 * (B-BASE-13), never cancelling another visit (`async`). Null when the answer did not come.
 */
export function reloadProp<T>(prop: string, params: Record<string, string | number>): Promise<T | null> {
  return new Promise((resolve) => {
    const url = new URL(window.location.href)
    for (const [k, v] of Object.entries(params)) url.searchParams.set(k, String(v))
    let done = false
    router.visit(`${url.pathname}${url.search}`, {
      only: [prop],
      async: true,
      preserveState: true,
      preserveScroll: true,
      preserveUrl: true,
      replace: true,
      onSuccess: (pg) => {
        done = true
        resolve(((pg.props as Record<string, unknown>)[prop] as T | undefined) ?? null)
      },
      onFinish: () => !done && resolve(null),
    })
  })
}
