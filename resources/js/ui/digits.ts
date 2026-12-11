import type { Directive } from 'vue'

/**
 * `v-digits` — a field that takes digits only (B-FIELD-8): a key, a paste or a drop that would put anything else in it
 * (a point, a comma, a letter, a sign) is refused before it lands, so the value never holds it; `v-digits="false"`
 * switches it off (a quantity whose unit takes decimals). On the field or on any element around it (the event bubbles).
 * The kind of keyboard is the field's own `inputmode="numeric"`.
 */

/** Whether the text an input event would insert holds anything but digits. */
export function notDigits(data: string | null | undefined): boolean {
  return !!data && /\D/.test(data)
}

interface DigitsState {
  on: boolean
  off: () => void
}
const states = new WeakMap<HTMLElement, DigitsState>()

export const vDigits: Directive<HTMLElement, boolean | undefined> = {
  mounted(el, binding) {
    const onBefore = (e: Event) => {
      const st = states.get(el)
      if (st?.on && notDigits((e as InputEvent).data)) e.preventDefault()
    }
    el.addEventListener('beforeinput', onBefore)
    states.set(el, { on: binding.value !== false, off: () => el.removeEventListener('beforeinput', onBefore) })
  },
  updated(el, binding) {
    const st = states.get(el)
    if (st) st.on = binding.value !== false
  },
  unmounted(el) {
    states.get(el)?.off()
    states.delete(el)
  },
}
