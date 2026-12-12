/** The window's widths (B-MODAL-2). `xl` is a window with a table (G-UX-28, AS-019): Tabler's lg as its least width,
 *  `tb-modal-fit` (app.css) lets it grow to its table's width, up to the screen less the page gutters. */
export type ModalSize = 'sm' | 'md' | 'lg' | 'xl'

export function modalSizeClass(size: ModalSize): string[] {
  if (size === 'sm') return ['modal-sm']
  if (size === 'lg') return ['modal-lg']
  if (size === 'xl') return ['modal-lg', 'tb-modal-fit']
  return []
}
