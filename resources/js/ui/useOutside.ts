import { onBeforeUnmount, watch, type Ref } from 'vue'
import { isTopLayer, popLayer, pushLayer } from './layers'

/**
 * A popover (dropdown, menu, autocomplete list): closes on a press outside its root and on Escape — Escape only
 * when it is the uppermost layer, so a dropdown inside a modal closes alone (B-BASE-13, B-FILTER-12).
 */
export function useOutside(root: Ref<HTMLElement | null>, open: Ref<boolean>, close: () => void) {
  let id = 0
  function onDown(e: PointerEvent) {
    if (root.value && !root.value.contains(e.target as Node) && (!id || isTopLayer(id))) close()
  }
  function off() {
    document.removeEventListener('pointerdown', onDown, true)
    // Focus returns to the trigger only when it was inside the popover (Escape, a pick) or lost — never stolen
    // from a control the person pressed outside (B-FILTER-13).
    const a = document.activeElement
    const restore = !a || a === document.body || !!root.value?.contains(a)
    if (id) popLayer(id, { restoreFocus: restore })
    id = 0
  }
  watch(open, (o) => {
    off()
    if (o) {
      document.addEventListener('pointerdown', onDown, true)
      id = pushLayer('popover', close, () => root.value)
    }
  })
  onBeforeUnmount(off)
}
