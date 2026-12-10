/** PX-20: a filter dropdown reads its chosen value in place of its name. */

export interface FilterLabel {
  /** What the chip shows: the name, the one value, or the first value + «+N». */
  text: string
  /** The «+N» part alone, drawn as a quiet suffix (null with fewer than two). */
  more: string | null
  /** The chip is «on» (something chosen). */
  on: boolean
  /** Tooltip and aria-label: «Name · Value» or the name alone. */
  aria: string
}

export function filterLabel(name: string, chosenLabels: readonly string[]): FilterLabel {
  if (!chosenLabels.length) return { text: name, more: null, on: false, aria: name }
  const [first, ...rest] = chosenLabels
  const more = rest.length ? `+${rest.length}` : null
  return { text: first!, more, on: true, aria: `${name} · ${chosenLabels.join(', ')}` }
}

/** Toggles a value in a multi-choice list, keeping the options' order. */
export function toggleValue(chosen: readonly string[], value: string, order: readonly string[]): string[] {
  const set = new Set(chosen)
  if (set.has(value)) set.delete(value)
  else set.add(value)
  return order.filter((v) => set.has(v))
}
