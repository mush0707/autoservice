<script setup lang="ts">
/** The toasts of `useToasts()`; mounted once by the app. A danger toast stays until closed. */
import { useI18n } from 'vue-i18n'
import { IconAlertTriangle, IconCircleCheck, IconInfoCircle, IconX } from '@tabler/icons-vue'
import { useToasts, type ToastKind } from '@/stores/toasts'

const toasts = useToasts()
const { t } = useI18n()
const icon = { success: IconCircleCheck, info: IconInfoCircle, warning: IconAlertTriangle, danger: IconAlertTriangle }
const tone: Record<ToastKind, string> = { success: 'text-success', info: 'text-azure', warning: 'text-warning', danger: 'text-danger' }
</script>

<template>
  <div class="tb-toasts" aria-live="polite">
    <div v-for="x in toasts.items" :key="x.id" class="toast show" :role="x.kind === 'danger' ? 'alert' : 'status'">
      <div class="toast-header gap-2">
        <component :is="icon[x.kind]" :size="18" :class="tone[x.kind]" aria-hidden="true" />
        <strong class="me-auto">{{ x.title }}</strong>
        <button type="button" class="btn btn-icon btn-sm btn-quiet" :aria-label="t('ui.close')" :title="t('ui.close')" @click="toasts.dismiss(x.id)">
          <IconX :size="14" />
        </button>
      </div>
      <div v-if="x.text" class="toast-body">{{ x.text }}</div>
    </div>
  </div>
</template>
