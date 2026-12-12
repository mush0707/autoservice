/** PX-22's keyboard: arrows move the choice along the track, skipping disabled options; Home / End jump. */

export interface SegOption { value: string; disabled?: boolean }

export function moveChoice(options: readonly SegOption[], current: string, key: string): string | null {
  const enabled = options.filter((o) => !o.disabled)
  if (!enabled.length) return null
  const i = enabled.findIndex((o) => o.value === current)
  switch (key) {
    case 'ArrowRight':
    case 'ArrowDown':
      return enabled[(i + 1 + enabled.length) % enabled.length]!.value
    case 'ArrowLeft':
    case 'ArrowUp':
      return enabled[(i - 1 + enabled.length) % enabled.length]!.value
    case 'Home':
      return enabled[0]!.value
    case 'End':
      return enabled[enabled.length - 1]!.value
    default:
      return null
  }
}

/** B-SEGFIELD-1, -3: a segmented field's placeholder — «<name>, <option>» when its measured width fits the input's room
 *  (or when either cannot be measured), else «<name>» alone: the option stays beside it as the suffix. */
export function placeholderFor(name: string, option: string | null, fullWidth: number | null, room: number | null): string {
  if (!option) return name
  if (fullWidth === null || room === null || fullWidth <= room) return `${name}, ${option}`
  return name
}
