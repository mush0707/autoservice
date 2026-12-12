/** B-ICON-6: where an (i)'s popover starts, relative to its button's start — under the button when it fits, else moved
 *  just enough to stay inside the screen less the gutter, so it is never cut at 390 px. */
export function infoShift(left: number, width: number, viewport: number, gutter: number): number {
  const start = Math.min(left, viewport - gutter - width)
  return Math.round(Math.max(start, gutter) - left)
}
