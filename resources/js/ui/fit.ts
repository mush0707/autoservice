/** Layout helpers of the kit (program/design/behaviours.md § 18). */

/** B-LAYOUT-6: the room a popover may take below its top — the viewport's height less the popover's top and the page
 *  gutter, never negative. A popover taller than this scrolls inside, its last action a sticky foot. */
export function popoverRoom(top: number, viewport: number, gutter: number): number {
  return Math.max(0, Math.floor(viewport - top - gutter))
}

/** The page gutter in px as the CSS gives it (`--page-gutter`, B-LAYOUT-1); 16 when it cannot be read. */
export function pageGutter(): number {
  const v = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--page-gutter'))
  return Number.isFinite(v) && v > 0 ? v : 16
}

/** The crumbs of a page header (B-HEADER-1). */
export interface Crumb {
  label: string
  to?: string
}

/** B-LAYOUT-11: when the header's row is too short for the whole breadcrumb, only its parent stands, as a back link —
 *  the last crumb that links somewhere; none when no crumb links. */
export function backCrumb(crumbs: readonly Crumb[] | undefined): Required<Crumb> | null {
  for (let i = (crumbs?.length ?? 0) - 1; i >= 0; i--) {
    const c = crumbs![i]!
    if (c.to) return { label: c.label, to: c.to }
  }
  return null
}

/** B-LAYOUT-11: the whole breadcrumb fits when its one-line width is within the row's width (a pixel of rounding kept). */
export function crumbsFit(full: number, room: number): boolean {
  return room <= 0 || full <= room + 1
}
