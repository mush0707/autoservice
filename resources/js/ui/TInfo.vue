<script setup lang="ts">
/**
 * An (i) info button (B-ICON-6, G-UX-25 — AS-014): a bordered icon button (B-NEVER-2, B-ICON-2) beside an option whose
 * meaning is not obvious; a press or Enter / Space opens a short description under it (`--motion-fast`, 4 px — the
 * kit's `tb-pop`), a second press, Escape, an outside press or the focus leaving close it (`useOutside`, B-BASE-9) and
 * the focus comes back to the button. It opens under the button, moved only as far as the screen's edge less the
 * gutter asks (`infoShift`), never cut on a phone. Its name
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
  if (b && w) shift.value = infoShift(b.left, w, document.documentElement.clientWidth, pageGutter())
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
      :aria-describedby="open ? `${uid}-info` : undefined"
      @click.stop="toggle"
    >
      <IconInfoCircle :size="16" stroke-width="1.75" aria-hidden="true" />
    </button>
    <Transition name="tb-pop">
      <span v-if="open" :id="`${uid}-info`" ref="pop" class="tb-info-pop" :style="{ insetInlineStart: `${shift}px` }" role="note">{{ text }}</span>
    </Transition>
  </span>
</template>
