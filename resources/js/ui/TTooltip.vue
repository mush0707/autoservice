<script setup lang="ts">
/**
 * A tooltip (B-HOVER-4 — AS-009): the name or the reason of a control. On a desktop it waits `--delay-tooltip` on hover
 * or keyboard focus and leaves at once (`--motion-fast`, 4 px); on touch, where there is no hover, a press on the control
 * shows it and a press anywhere else hides it — so a disabled control can still say why (the order's cancel once in an
 * invoice — B-ORDER-6). `focusable`: the wrapper takes the keyboard focus for a disabled control, which cannot. The text
 * is the control's description (`aria-describedby`), never its only label.
 */
import { ref, useId } from 'vue'
import { useOutside } from './useOutside'

const props = defineProps<{ text: string; focusable?: boolean }>()
const uid = useId()
const shown = ref(false)
const root = ref<HTMLElement | null>(null)
useOutside(root, shown, () => (shown.value = false))
function onPointer(e: PointerEvent) {
  if (e.pointerType !== 'mouse') shown.value = !shown.value
}
defineExpose({ text: props.text })
</script>

<template>
  <span
    ref="root"
    class="tb-tip-host"
    :class="{ 'is-open': shown }"
    :tabindex="focusable ? 0 : undefined"
    :aria-describedby="`${uid}-tip`"
    @pointerup="onPointer"
    @keydown.esc="shown = false"
  >
    <slot />
    <span :id="`${uid}-tip`" role="tooltip" class="tb-tip">{{ text }}</span>
  </span>
</template>
