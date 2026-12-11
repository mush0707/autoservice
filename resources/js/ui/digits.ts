import type { Directive } from 'vue'

/**
 * `v-digits` — a field that takes digits only (B-FIELD-8): a key, a paste or a drop that would put anything else in it
 * (a point, a comma, a letter, a sign) is refused before it lands where the browser lets the input be cancelled (an
 * IME's composition cannot be: there the value's own check says it under the field); `v-digits="false"`
 * switches it off (a quantity whose unit takes decimals). On the field or on any element around it (the event bubbles).
 * The kind of keyboard is the field's own `inputmode="numeric"`. A refused character is never silent: the element gets
 * a bubbling `digits-refused` event, and the field says why until it is left (B-FIELD-8) — «1.5» typed fast is «15»
 * with the reason under it, never a quiet «15».
 */

/** Whether the text an input event would insert holds anything but digits. */
export function notDigits(data: string | null | undefined): boolean {
  return !!data && /\D/.test(data)
}

/** The event a refused character sends from the field. */
export const DIGITS_REFUSED = 'digits-refused'

interface DigitsState {
  on: boolean
  off: () => void
}
const states = new WeakMap<HTMLElement, DigitsState>()

export const vDigits: Directive<HTMLElement, boolean | undefined> = {
  mounted(el, binding) {
    const onBefore = (e: Event) => {
      const st = states.get(el)
      const ie = e as InputEvent
      // a paste or a drop may carry its text in `dataTransfer` with `data` null
      if (!st?.on || !notDigits(ie.data || ie.dataTransfer?.getData('text/plain'))) return
      // an IME's composition cannot be cancelled: the character lands and the value's own check says it under the field
      if (e.cancelable) e.preventDefault()
      e.target?.dispatchEvent(new CustomEvent(DIGITS_REFUSED, { bubbles: true }))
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
