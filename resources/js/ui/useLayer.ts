import { nextTick, onBeforeUnmount, watch, type Ref } from 'vue'
import { isTopLayer, popLayer, pushLayer, type LayerKind } from './layers'

/** A coarse pointer (a tablet, a phone): a window does not focus a text field on open, so no keyboard jumps up (B-FORM-3). */
function coarse(): boolean {
  return typeof window !== 'undefined' && typeof window.matchMedia === 'function' && window.matchMedia('(pointer: coarse)').matches
}

/**
 * A window over the page (B-MODAL-6, B-DRAWER-4): registers on the overlay stack (Escape closes only the
 * uppermost layer, Tab stays inside, the page's scroll is locked), focuses its `[autofocus]` element or itself on
 * open, and returns focus to the opener on close (B-BASE-10). `canEsc` false keeps it open (a busy confirm).
 */
export function useLayer(
  open: Ref<boolean>,
  panel: Ref<HTMLElement | null>,
  close: () => void,
  canEsc: () => boolean = () => true,
  kind: LayerKind = 'modal',
) {
  let id = 0
  watch(
    open,
    async (o, was) => {
      if (o && !id) {
        id = pushLayer(kind, () => canEsc() && close(), () => panel.value)
        await nextTick()
        const auto = panel.value?.querySelector<HTMLElement>('[autofocus]')
        const isText = auto?.matches('input:not([type=checkbox]):not([type=radio]),textarea,select')
        const target = auto && !(isText && coarse()) ? auto : panel.value
        target?.focus({ preventScroll: true })
      } else if (!o && was && id) {
        popLayer(id)
        id = 0
      }
    },
    { immediate: true },
  )
  onBeforeUnmount(() => {
    if (id) popLayer(id, { restoreFocus: false })
    id = 0
  })
  /** Is this window the uppermost layer now (an outside press is its own only then — B-LAYER-3)? */
  return { isTop: () => !!id && isTopLayer(id) }
}
