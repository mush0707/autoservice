<script setup lang="ts">
/**
 * A file's field (B-FILE-1…6 — AS-009): a dashed drop area with its words and a bordered «Ընտրել ֆայլ» (a drop on a
 * desktop or a tablet, the button everywhere — B-ROWACT-9: no gesture is the only way); once chosen, the file's row —
 * its name, its size, and the page's own end (a bordered ✕ by default, «Այլ ֆայլ» or a spinner from the slot `end`).
 * `accept` is a hint to the browser only: the server checks the type and the size (B-BASE-12). `block`: the large
 * centred area of a window whose first step is the file (the invoice's import); else one line (the PO contract).
 * `name`: whose file it is when a window holds several (the import's kinds — AS-017): the button and the ✕ say it to a
 * screen reader, and the refusal is tied to them (B-FILE-7).
 */
import { computed, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconFileSpreadsheet, IconFileUpload, IconFolderOpen, IconX } from '@tabler/icons-vue'
import TButton from './TButton.vue'
import { vPress } from './press'

const props = defineProps<{ label?: string; name?: string; text: string; accept?: string; block?: boolean; meta?: string; error?: string; disabled?: boolean }>()
const file = defineModel<File | null>({ default: null })
const emit = defineEmits<{ picked: [file: File] }>()
const { t } = useI18n()
const uid = useId()
const input = ref<HTMLInputElement | null>(null)
const over = ref(false)

function take(f: File | null | undefined) {
  if (!f || props.disabled) return
  file.value = f
  emit('picked', f)
}
function onChange(e: Event) {
  const el = e.target as HTMLInputElement
  take(el.files?.[0])
  el.value = '' // the same file again is a new choice
}
function onDrop(e: DragEvent) {
  over.value = false
  take(e.dataTransfer?.files?.[0])
}
const size = computed(() => {
  const b = file.value?.size ?? 0
  return b < 1024 * 1024 ? `${Math.max(1, Math.round(b / 1024))} KB` : `${(b / 1024 / 1024).toFixed(1)} MB`
})
const named = (what: string) => (props.name ? `${what} — ${props.name}` : undefined)
const errId = `${uid}-err`
defineExpose({ choose: () => input.value?.click() })
</script>

<template>
  <div>
    <div v-if="label" class="form-label">{{ label }}</div>
    <input :id="uid" ref="input" type="file" class="visually-hidden" :accept="accept" tabindex="-1" aria-hidden="true" @change="onChange" />
    <div v-if="file" class="tb-file-row" :class="{ 'is-invalid': error }">
      <IconFileSpreadsheet :size="22" class="text-secondary flex-shrink-0" aria-hidden="true" />
      <div class="flex-fill min-w-0">
        <div class="font-monospace fw-medium small tb-break">{{ file.name }}</div>
        <div class="text-secondary small tb-num">{{ meta ?? size }}</div>
      </div>
      <slot name="end">
        <button v-press type="button" class="btn btn-icon btn-quiet tb-hit" :aria-label="named(t('ui.fileRemove')) ?? t('ui.fileRemove')" :title="t('ui.fileRemove')" :aria-describedby="error ? errId : undefined" @click="file = null">
          <IconX :size="16" />
        </button>
      </slot>
    </div>
    <div
      v-else
      class="tb-file-drop"
      :class="{ 'is-block': block, 'is-over': over, 'is-invalid': error }"
      @dragover.prevent="over = true"
      @dragleave="over = false"
      @drop.prevent="onDrop"
    >
      <IconFileUpload :size="block ? 40 : 28" class="text-secondary" stroke-width="1.5" aria-hidden="true" />
      <div :class="block ? 'fw-medium' : 'text-secondary flex-fill'">{{ text }}</div>
      <TButton :icon="IconFolderOpen" :disabled="disabled" :aria-label="named(t('ui.chooseFile'))" :aria-describedby="error ? errId : undefined" @click="input?.click()">{{ t('ui.chooseFile') }}</TButton>
    </div>
    <div v-if="error" :id="errId" class="invalid-feedback d-block">{{ error }}</div>
  </div>
</template>
