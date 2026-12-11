import { onBeforeUnmount, watch, type Ref } from 'vue'
import { isTopLayer, popLayer, pushLayer } from './layers'

/**
 * A popover (dropdown, menu, autocomplete list): closes on a press outside its root, on Escape and when the focus
 * leaves its root (Tab — B-AUTO-7) — a press or Escape only when it is the uppermost layer, so a dropdown inside a
 * modal closes alone (B-BASE-9, B-LAYER-3). On close the focus goes back to its trigger when it was inside it.
 */
export function useOutside(root: Ref<HTMLElement | null>, open: Ref<boolean>, close: () => void) {
  let id = 0
  function onDown(e: PointerEvent) {
    if (root.value && !root.value.contains(e.target as Node) && (!id || isTopLayer(id))) close()
  }
  function onFocusOut(e: FocusEvent) {
    const to = e.relatedTarget as Node | null
    if (to && root.value && !root.value.contains(to)) close()
  }
  function off() {
    document.removeEventListener('pointerdown', onDown, true)
    root.value?.removeEventListener('focusout', onFocusOut)
    // Focus returns to the trigger only when it was inside the popover (Escape, a pick) or lost — never stolen
    // from a control the person pressed outside (B-LAYER-3).
    const a = document.activeElement
    const restore = !a || a === document.body || !!root.value?.contains(a)
    const trigger = root.value?.querySelector<HTMLElement>('button[aria-expanded]') ?? null
    if (id) popLayer(id, { restoreFocus: restore, fallback: trigger })
    id = 0
  }
  watch(open, (o) => {
    off()
    if (o) {
      document.addEventListener('pointerdown', onDown, true)
      root.value?.addEventListener('focusout', onFocusOut)
      id = pushLayer('popover', close, () => root.value)
    }
  })
  onBeforeUnmount(off)
}
