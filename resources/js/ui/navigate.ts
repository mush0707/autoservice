import { router } from '@inertiajs/vue3'
import { afterPress, holdChosen } from './motion'

/** A click the browser must keep for itself: a new tab / window, a download, a non-main button (B-PRESS-10). */
export function isModifiedClick(e: MouseEvent): boolean {
  return e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.defaultPrevented
}

/**
 * A link or a row that opens a page: its pressed state shows for 150 ms, then the Inertia visit runs
 * (G-UX-13, B-PRESS-4; at once under reduced motion). A modified click is left to the browser.
 * Use on a real `<a href>` so a new tab, the context menu and the keyboard keep working.
 */
export function pressNavigate(e: MouseEvent, href: string): void {
  if (isModifiedClick(e)) return
  e.preventDefault()
  holdChosen(e.currentTarget as Element | null)
  afterPress(() => router.visit(href))
}
