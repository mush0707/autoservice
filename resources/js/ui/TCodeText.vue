<script setup lang="ts">
/** An OEM number or a cell code in mono; `copyable` adds a bordered copy button. */
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconCheck, IconCopy } from '@tabler/icons-vue'
import { COPIED_HOLD } from './motion'
const props = defineProps<{ code: string; copyable?: boolean }>()
const { t } = useI18n()
const done = ref(false)
async function copy() {
  try {
    await navigator.clipboard.writeText(props.code)
    done.value = true
    setTimeout(() => (done.value = false), COPIED_HOLD)
  } catch {
    /* no clipboard: the code stays selectable */
  }
}
</script>

<template>
  <span class="d-inline-flex align-items-center gap-1">
    <code class="tb-code">{{ code }}</code>
    <button
      v-if="copyable"
      type="button"
      class="btn btn-icon btn-sm btn-quiet"
      :aria-label="done ? t('ui.copied') : t('ui.copy')"
      :title="done ? t('ui.copied') : t('ui.copy')"
      @click="copy"
    >
      <IconCheck v-if="done" :size="14" class="text-success" />
      <IconCopy v-else :size="14" />
    </button>
  </span>
</template>
