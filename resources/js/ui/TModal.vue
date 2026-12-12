<script setup lang="ts">
/**
 * Tabler's modal under the law (B-MODAL-*). A small window opens in the centre at every width, above every bar
 * (G-UX-19); the close is a bordered button (G-UX-16) at the right end of the head (B-MODAL-15, G-UX-24). It fades
 * in and grows from 0.98 with its backdrop at once (--motion-slow, out in --motion-fast; none under reduced motion —
 * B-MODAL-12). Escape closes only it when it is the uppermost layer; Tab stays inside; focus returns to the opener
 * (B-BASE-9, -10). A window never opens another window: only a confirm may stand above it (B-MODAL-10) —
 * `layer="confirm"`.
 * `dirty`: every way of closing it (✕, Escape, «Չեղարկել» through the footer's `close`) asks the unsaved-changes
 * guard first (B-GUARD-2). `closeOnOutside` false for a form or a confirm (B-MODAL-7).
 * `size="xl"`: a window with a table (B-MODAL-2, G-UX-28) — as wide as its table needs, from lg's width up to the
 * screen less the page gutters (B-LAYOUT-1); on a phone the same width as every window, its table record rows
 * (B-TABLE-7) or scrolling inside.
 */
import { computed, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconX } from '@tabler/icons-vue'
import { useLayer } from './useLayer'
import { useGuard } from '@/stores/guard'
import { MOTION, motionMs } from './motion'
import type { LayerKind } from './layers'
import { vPress } from './press'
import { modalSizeClass, type ModalSize } from './modalSize'

const props = withDefaults(
  defineProps<{
    title: string
    size?: ModalSize
    status?: 'danger' | 'success' | 'warning' | null
    /** Busy: Escape, ✕ and the backdrop do nothing (a confirm while its action runs — B-CONFIRM-7). */
    persistent?: boolean
    dirty?: boolean
    closeOnOutside?: boolean
    layer?: Extract<LayerKind, 'modal' | 'confirm'>
  }>(),
  { size: 'md', status: null, closeOnOutside: true, layer: 'modal' },
)
const open = defineModel<boolean>('open', { default: false })
const { t } = useI18n()
const uid = useId()
const panel = ref<HTMLElement | null>(null)
const guard = useGuard()
const duration = computed(() => ({ enter: motionMs(MOTION.slow), leave: motionMs(MOTION.fast) }))

/** Every close but a save's: through the guard when the window holds unsaved changes. */
async function requestClose() {
  if (props.persistent) return
  if (props.dirty && !(await guard.ask())) return
  open.value = false
}
function onOutside() {
  if (props.closeOnOutside && !props.dirty && topAtDown) void requestClose()
}
const win = useLayer(open, panel, () => void requestClose(), () => !props.persistent, props.layer)
/** B-LAYER-3: a press on the backdrop closes the window only when nothing was open above it at that moment. */
let topAtDown = false
function markDown() {
  topAtDown = win.isTop()
}
defineExpose({ requestClose })
</script>

<template>
  <Teleport to="body">
    <Transition name="tb-modal" :duration="duration">
      <div v-if="open" class="tb-layer" :class="{ 'tb-layer-confirm': layer === 'confirm' }">
        <div class="modal modal-blur show d-block" role="presentation" tabindex="-1"
          @pointerdown.self="markDown"
          @mousedown.self="onOutside"
        >
          <div
            ref="panel"
            class="modal-dialog modal-dialog-centered modal-dialog-scrollable"
            :class="modalSizeClass(size)"
            role="dialog"
            aria-modal="true"
            :aria-labelledby="`${uid}-title`"
            tabindex="-1"
          >
            <div class="modal-content">
              <div v-if="status" class="modal-status" :class="`bg-${status}`" />
              <!-- B-MODAL-15: the title at the start, the ✕ at the end; a long title wraps, never moves the ✕ -->
              <div class="modal-header tb-win-head">
                <h5 :id="`${uid}-title`" class="modal-title">{{ title }}</h5>
                <button
                  v-press
                  type="button"
                  class="btn btn-icon btn-sm btn-quiet tb-hit"
                  :aria-label="t('ui.close')"
                  :title="t('ui.close')"
                  :disabled="persistent"
                  @click="requestClose"
                >
                  <IconX :size="16" />
                </button>
              </div>
              <div class="modal-body"><slot /></div>
              <div v-if="$slots.footer" class="modal-footer"><slot name="footer" :close="requestClose" /></div>
            </div>
          </div>
        </div>
        <div class="modal-backdrop show" />
      </div>
    </Transition>
  </Teleport>
</template>
