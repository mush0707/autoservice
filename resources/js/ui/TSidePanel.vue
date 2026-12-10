<script setup lang="ts">
/** Tabler's offcanvas from the end: a long form or a detail beside the list. Full width on a phone. */
import { ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconX } from '@tabler/icons-vue'
import { useLayer } from './useLayer'

withDefaults(defineProps<{ title: string; width?: string }>(), { width: '32rem' })
const open = defineModel<boolean>('open', { default: false })
const { t } = useI18n()
const uid = useId()
const panel = ref<HTMLElement | null>(null)
function close() {
  open.value = false
}
useLayer(open, panel, close)
</script>

<template>
  <Teleport to="body">
    <template v-if="open">
      <div
        ref="panel"
        class="offcanvas offcanvas-end show tb-side"
        :style="{ '--tblr-offcanvas-width': `min(${width}, 100vw)`, visibility: 'visible' }"
        role="dialog"
        aria-modal="true"
        :aria-labelledby="`${uid}-title`"
        tabindex="-1"
      >
        <div class="offcanvas-header">
          <h2 :id="`${uid}-title`" class="offcanvas-title">{{ title }}</h2>
          <button type="button" class="btn btn-icon btn-sm btn-quiet" :aria-label="t('ui.close')" :title="t('ui.close')" @click="close">
            <IconX :size="16" />
          </button>
        </div>
        <div class="offcanvas-body"><slot /></div>
        <div v-if="$slots.footer" class="border-top p-3 d-flex gap-2 justify-content-end"><slot name="footer" :close="close" /></div>
      </div>
      <div class="offcanvas-backdrop fade show" @click="close" />
    </template>
  </Teleport>
</template>
