/** PX-23: a width is shown with its device — monitor ≥ 1100, tablet 600–1099, phone < 600. */
export type Device = 'desktop' | 'tablet' | 'phone'
export function deviceOf(width: number): Device {
  if (width >= 1100) return 'desktop'
  if (width >= 600) return 'tablet'
  return 'phone'
}
