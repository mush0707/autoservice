<script setup lang="ts">
/**
 * Tabler's offcanvas from the end (B-DRAWER-*): a long form or a detail beside the list — never a preview between a
 * row and its page (B-DRAWER-1). Full width on a phone. It comes 24 px from the end with a fade (--motion-slow; out in
 * --motion-fast; none under reduced motion — B-DRAWER-8), never across the whole screen, never pushing the page.
 * Escape / ✕ / «Չեղարկել» close it through the unsaved-changes guard when `dirty` (B-GUARD-2); an outside press closes
 * only a clean panel (B-DRAWER-5). Focus is kept inside and returns to the opener (B-BASE-10). Its head is the kit's
 * window head: the title at the start, the ✕ at the right end at every width (B-MODAL-15, G-UX-24).
 */
import { computed, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconX } from '@tabler/icons-vue'
import { useLayer } from './useLayer'
import { useGuard } from '@/stores/guard'
import { MOTION, motionMs } from './motion'
import { vPress } from './press'

const props = withDefaults(defineProps<{ title: string; width?: string; dirty?: boolean }>(), { width: '32rem' })
const open = defineModel<boolean>('open', { default: false })
const { t } = useI18n()
const uid = useId()
const panel = ref<HTMLElement | null>(null)
const guard = useGuard()
const duration = computed(() => ({ enter: motionMs(MOTION.slow), leave: motionMs(MOTION.fast) }))

async function requestClose() {
  if (props.dirty && !(await guard.ask())) return
  open.value = false
}
function onOutside() {
  if (!props.dirty && topAtDown) void requestClose()
}
const win = useLayer(open, panel, () => void requestClose(), () => true, 'panel')
/** B-LAYER-3: a press on the backdrop closes the panel only when nothing was open above it at that moment. */
let topAtDown = false
function markDown() {
  topAtDown = win.isTop()
}
defineExpose({ requestClose })
</script>

<template>
  <Teleport to="body">
    <Transition name="tb-side" :duration="duration">
      <div v-if="open" class="tb-layer">
        <div
          ref="panel"
          class="offcanvas offcanvas-end show tb-side"
          :style="{ '--tblr-offcanvas-width': `min(${width}, 100vw)`, visibility: 'visible' }"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="`${uid}-title`"
          tabindex="-1"
        >
          <!-- B-MODAL-15: the title at the start, the ✕ at the end, the title cut before it pushes the ✕ -->
          <div class="offcanvas-header tb-win-head">
            <h2 :id="`${uid}-title`" class="offcanvas-title" :title="title">{{ title }}</h2>
            <button v-press type="button" class="btn btn-icon btn-sm btn-quiet tb-hit" :aria-label="t('ui.close')" :title="t('ui.close')" @click="requestClose">
              <IconX :size="16" />
            </button>
          </div>
          <div class="offcanvas-body"><slot /></div>
          <div v-if="$slots.footer" class="border-top p-3 d-flex gap-2 justify-content-end"><slot name="footer" :close="requestClose" /></div>
        </div>
        <div class="offcanvas-backdrop show" @pointerdown="markDown" @click="onOutside" />
      </div>
    </Transition>
  </Teleport>
</template>
