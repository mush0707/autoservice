/** The unsaved-changes guard's logic (B-GUARD-*, B-FORM-8), kept apart so it is tested alone. */

/** A value as the guard compares it: text trimmed with its inner spaces folded, empty text = null, lists sorted
 *  when their order does not matter (B-FORM-8: a field brought back to its first value is clean again). */
export function normalize(v: unknown): unknown {
  if (typeof v === 'string') {
    const s = v.trim().replace(/\s+/g, ' ')
    return s === '' ? null : s
  }
  if (v === undefined || v === '') return null
  if (Array.isArray(v)) return v.map(normalize)
  if (v && typeof v === 'object' && !(v instanceof Date) && !(v instanceof File)) {
    const out: Record<string, unknown> = {}
    for (const k of Object.keys(v as object).sort()) out[k] = normalize((v as Record<string, unknown>)[k])
    return out
  }
  if (v instanceof Date) return v.toISOString()
  return v
}

/** The keys whose value differs from the first one. */
export function dirtyKeys(initial: Record<string, unknown>, current: Record<string, unknown>): string[] {
  const keys = new Set([...Object.keys(initial), ...Object.keys(current)])
  return [...keys].filter((k) => JSON.stringify(normalize(initial[k])) !== JSON.stringify(normalize(current[k])))
}

export function isDirty(initial: Record<string, unknown>, current: Record<string, unknown>): boolean {
  return dirtyKeys(initial, current).length > 0
}

/** What the guard needs of an Inertia visit. */
export interface VisitLike {
  method: string
  url: URL | string
  only?: string[]
  preserveState?: boolean | string | ((...a: never[]) => boolean)
  prefetch?: boolean
}

/**
 * Does this visit leave the page (and so needs the guard)? A GET to another page does; the form's own submit
 * (a POST / PUT / PATCH / DELETE), a partial reload (`only`) and a same-page query change kept in state (a filter,
 * a page of the list — `preserveState`) and a prefetch (a hovered link) do not.
 */
export function leavesPage(visit: VisitLike, currentHref: string): boolean {
  if (visit.prefetch) return false
  if (visit.method.toLowerCase() !== 'get') return false
  if (visit.only && visit.only.length) return false
  const to = new URL(String(visit.url), currentHref)
  const from = new URL(currentHref)
  if (to.pathname === from.pathname && visit.preserveState) return false
  return true
}
