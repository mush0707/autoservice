import { nextTick, onBeforeUnmount, watch, type Ref } from 'vue'

let openLayers = 0
const FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])'

/** A window over the page: locks the page's scroll, closes on Escape, keeps Tab inside, returns focus on close. */
export function useLayer(open: Ref<boolean>, panel: Ref<HTMLElement | null>, close: () => void, closeOnEsc: () => boolean = () => true) {
  let back: HTMLElement | null = null
  function onKey(e: KeyboardEvent) {
    if (e.key === 'Escape' && closeOnEsc()) {
      e.stopPropagation()
      close()
      return
    }
    if (e.key !== 'Tab' || !panel.value) return
    const items = [...panel.value.querySelectorAll<HTMLElement>(FOCUSABLE)]
    if (!items.length) return
    const first = items[0]!
    const last = items[items.length - 1]!
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault()
      last.focus()
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault()
      first.focus()
    }
  }
  function lock(on: boolean) {
    openLayers = Math.max(0, openLayers + (on ? 1 : -1))
    document.body.classList.toggle('modal-open', openLayers > 0)
    document.body.style.overflow = openLayers > 0 ? 'hidden' : ''
  }
  watch(
    open,
    async (o, was) => {
      if (o) {
        back = document.activeElement as HTMLElement | null
        lock(true)
        document.addEventListener('keydown', onKey)
        await nextTick()
        const target = panel.value?.querySelector<HTMLElement>('[autofocus]') ?? panel.value
        target?.focus()
      } else if (was) {
        lock(false)
        document.removeEventListener('keydown', onKey)
        back?.focus?.()
      }
    },
    { immediate: true },
  )
  onBeforeUnmount(() => {
    if (open.value) lock(false)
    document.removeEventListener('keydown', onKey)
  })
}
