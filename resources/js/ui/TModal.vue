<script setup lang="ts">
/** Tabler's modal. A small window (size sm) opens in the centre at every width, above every bar (G-UX-19);
 *  the close is a bordered button (G-UX-16). A long window scrolls inside itself. */
import { ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconX } from '@tabler/icons-vue'
import { useLayer } from './useLayer'

const props = withDefaults(defineProps<{ title: string; size?: 'sm' | 'md' | 'lg'; status?: 'danger' | 'success' | 'warning' | null; persistent?: boolean }>(), {
  size: 'md',
  status: null,
})
const open = defineModel<boolean>('open', { default: false })
const { t } = useI18n()
const uid = useId()
const panel = ref<HTMLElement | null>(null)
function close() {
  open.value = false
}
useLayer(open, panel, close, () => !props.persistent)
</script>

<template>
  <Teleport to="body">
    <template v-if="open">
      <div class="modal modal-blur fade show d-block" role="presentation" tabindex="-1" @mousedown.self="!persistent && close()">
        <div
          ref="panel"
          class="modal-dialog modal-dialog-centered modal-dialog-scrollable"
          :class="{ 'modal-sm': size === 'sm', 'modal-lg': size === 'lg' }"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="`${uid}-title`"
          tabindex="-1"
        >
          <div class="modal-content">
            <div v-if="status" class="modal-status" :class="`bg-${status}`" />
            <div class="modal-header">
              <h5 :id="`${uid}-title`" class="modal-title">{{ title }}</h5>
              <button type="button" class="btn btn-icon btn-sm btn-quiet ms-auto" :aria-label="t('ui.close')" :title="t('ui.close')" @click="close">
                <IconX :size="16" />
              </button>
            </div>
            <div class="modal-body"><slot /></div>
            <div v-if="$slots.footer" class="modal-footer"><slot name="footer" :close="close" /></div>
          </div>
        </div>
      </div>
      <div class="modal-backdrop fade show" />
    </template>
  </Teleport>
</template>
