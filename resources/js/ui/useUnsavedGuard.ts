import { onBeforeUnmount, watch, type Ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { useGuard } from '@/stores/guard'
import { leavesPage } from './logic/dirty'

/**
 * The unsaved-changes guard of a page's form (B-GUARD-*): while `dirty` is true
 *  - a link / `router.visit` that leaves the page is held and the kit's centred confirm asks «Մնալ» /
 *    «Չպահպանել ու դուրս գալ»; on leave the same visit runs once more, unguarded (B-GUARD-3, -4);
 *  - a reload, a tab close or an address typed in asks the browser's own question (`beforeunload`, B-GUARD-5);
 *  - the form's own submit, a partial reload and a same-page filter change are never held (`leavesPage`);
 *  - with `draftKey` the values are kept in this tab's sessionStorage, so a native Back (which the guard does not
 *    stop — overlays and pages add no history entries of their own, B-GUARD-6, B-BASE-13) can offer them back: `takeDraft()`.
 * A window or a side panel uses its own `dirty` prop instead (TModal, TSidePanel — the same confirm).
 */
export function useUnsavedGuard<T = unknown>(dirty: Ref<boolean>, opts: { draftKey?: string; snapshot?: () => T } = {}) {
  const guard = useGuard()
  let bypass = false
  /** After `release()`: nothing is guarded until the form becomes dirty again (a save, then a visit, before the
   *  page's props cleared `dirty` — B-GUARD-7). */
  let released = false
  watch(dirty, (d, was) => {
    if (d && !was) released = false
  })

  const offBefore = router.on('before', (event) => {
    const visit = event.detail.visit
    if (bypass || released || !dirty.value || !leavesPage(visit, window.location.href)) return
    event.preventDefault()
    void guard.ask({ leaving: true }).then((leave) => {
      if (!leave) return
      bypass = true
      clearDraft()
      // the same visit once more, unguarded: its options only (not the old visit's id / state)
      router.visit(visit.url, {
        method: visit.method,
        data: visit.data,
        replace: visit.replace,
        preserveScroll: visit.preserveScroll,
        preserveState: visit.preserveState,
        only: visit.only,
        except: visit.except,
        headers: visit.headers,
        onFinish: () => (bypass = false),
      } as Parameters<typeof router.visit>[1])
    })
    return false
  })

  function onUnload(e: BeforeUnloadEvent) {
    if (!dirty.value || bypass || released) return
    e.preventDefault()
    e.returnValue = ''
  }
  window.addEventListener('beforeunload', onUnload)

  const key = opts.draftKey ? `tb.draft.${opts.draftKey}` : null
  function saveDraft() {
    if (!key || !opts.snapshot) return
    try {
      sessionStorage.setItem(key, JSON.stringify(opts.snapshot()))
    } catch {
      /* storage may be full or off: the guard still asks */
    }
  }
  function clearDraft() {
    if (!key) return
    try {
      sessionStorage.removeItem(key)
    } catch {
      /* ignore */
    }
  }
  /** The values left by a native Back while dirty, once; null when there are none (B-GUARD-6, -8: revalidate them). */
  function takeDraft(): T | null {
    if (!key) return null
    try {
      const raw = sessionStorage.getItem(key)
      sessionStorage.removeItem(key)
      return raw ? (JSON.parse(raw) as T) : null
    } catch {
      return null
    }
  }
  const stop = watch(
    () => [dirty.value, opts.snapshot?.()],
    () => (dirty.value ? saveDraft() : clearDraft()),
    { deep: true },
  )

  onBeforeUnmount(() => {
    offBefore()
    stop()
    window.removeEventListener('beforeunload', onUnload)
  })
  /** After a save (or an explicit discard): nothing to guard until the next change, nothing to offer back (B-GUARD-7). */
  function release() {
    released = true
    clearDraft()
  }
  return { takeDraft, release }
}
