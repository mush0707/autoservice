<script setup lang="ts">
/**
 * An (i) info button (B-ICON-6, G-UX-25 — AS-014): a bordered icon button (B-NEVER-2, B-ICON-2) beside an option whose
 * meaning is not obvious; a press or Enter / Space opens a short description under it (`--motion-fast`, 4 px — the
 * kit's `tb-pop`), a second press, Escape, an outside press or the focus leaving close it (`useOutside`, B-BASE-9) and
 * the focus comes back to the button. It opens under the button, moved only as far as the screen's edge less the
 * gutter of the box it scrolls in (a side panel's body, else the screen) asks (`infoShift`), never cut on a phone. A
 * screen reader hears the description when it opens: a live region always present takes the text (the toggletip). Its name
 * (`label`) says what it explains; the text is the description, read as the button's `aria-describedby` while open.
 */
import { nextTick, ref, useId } from 'vue'
import { IconInfoCircle } from '@tabler/icons-vue'
import { infoShift } from './logic/info'
import { pageGutter } from './fit'
import { useOutside } from './useOutside'
import { vPress } from './press'

defineProps<{ text: string; label: string }>()
const uid = useId()
const open = ref(false)
const shift = ref(0)
const root = ref<HTMLElement | null>(null)
const pop = ref<HTMLElement | null>(null)
useOutside(root, open, () => (open.value = false))

async function toggle() {
  open.value = !open.value
  if (!open.value) return
  shift.value = 0
  await nextTick()
  const b = root.value?.getBoundingClientRect()
  const w = pop.value?.offsetWidth ?? 0
  if (!b || !w) return
  const box = scrollBox(root.value)
  shift.value = infoShift(b.left - box.left, w, box.width, pageGutter())
}
/** The nearest ancestor that scrolls (its content box), else the screen — the box the popover must stay inside. */
function scrollBox(el: HTMLElement | null): { left: number; width: number } {
  for (let p = el?.parentElement; p && p !== document.body; p = p.parentElement) {
    const o = getComputedStyle(p)
    if (/(auto|scroll)/.test(o.overflowX + o.overflowY)) {
      const r = p.getBoundingClientRect()
      return { left: r.left + p.clientLeft, width: p.clientWidth }
    }
  }
  return { left: 0, width: document.documentElement.clientWidth }
}
</script>

<template>
  <span ref="root" class="tb-info">
    <button
      v-press
      type="button"
      class="btn btn-icon btn-sm btn-quiet tb-hit tb-info-btn"
      :aria-label="label"
      :title="label"
      :aria-expanded="open"
      :aria-controls="open ? `${uid}-info` : undefined"
      @click.stop="toggle"
    >
      <IconInfoCircle :size="16" stroke-width="1.75" aria-hidden="true" />
    </button>
    <Transition name="tb-pop">
      <span v-if="open" :id="`${uid}-info`" ref="pop" class="tb-info-pop" :style="{ insetInlineStart: `${shift}px` }" role="note" aria-hidden="true">{{ text }}</span>
    </Transition>
    <span class="visually-hidden" role="status" aria-live="polite">{{ open ? text : '' }}</span>
  </span>
</template>
