import { onBeforeUnmount, watch, type Ref } from 'vue'

/** Closes a popover on a press outside its root and on Escape. */
export function useOutside(root: Ref<HTMLElement | null>, open: Ref<boolean>, close: () => void) {
  function onDown(e: PointerEvent) {
    if (root.value && !root.value.contains(e.target as Node)) close()
  }
  function onKey(e: KeyboardEvent) {
    if (e.key === 'Escape') close()
  }
  function off() {
    document.removeEventListener('pointerdown', onDown, true)
    document.removeEventListener('keydown', onKey)
  }
  watch(open, (o) => {
    off()
    if (o) {
      document.addEventListener('pointerdown', onDown, true)
      document.addEventListener('keydown', onKey)
    }
  })
  onBeforeUnmount(off)
}
