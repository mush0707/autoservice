<script setup lang="ts">
/**
 * A destructive confirm (B-CONFIRM-*): a small centred window (G-UX-19) that names the object in its title or text
 * («Ջնջե՞լ «A-03-12» բջիջը» — B-CONFIRM-2), the danger status line, «Չեղարկել» bordered and focused (the safe
 * answer, B-CONFIRM-5), the destructive verb outlined in the danger colour (G-UX-17, B-CONFIRM-4). An outside press
 * does nothing; Escape means «Չեղարկել»; while the action runs nothing closes it (B-CONFIRM-6, -7). It is the one
 * layer allowed above a window (B-MODAL-12).
 */
import { useI18n } from 'vue-i18n'
import { IconAlertTriangle } from '@tabler/icons-vue'
import TModal from './TModal.vue'
import TButton from './TButton.vue'

defineProps<{ title: string; text?: string; confirmLabel: string; loading?: boolean }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ confirm: [] }>()
const { t } = useI18n()
</script>

<template>
  <TModal v-model:open="open" :title="title" size="sm" status="danger" :persistent="loading" layer="confirm" :close-on-outside="false">
    <div class="text-center py-2">
      <IconAlertTriangle class="text-danger mb-2" :size="40" stroke-width="1.5" aria-hidden="true" />
      <div v-if="text" class="text-secondary">{{ text }}</div>
      <slot />
    </div>
    <template #footer>
      <div class="w-100 d-flex gap-2">
        <TButton class="flex-fill" :disabled="loading" autofocus @click="open = false">{{ t('ui.cancel') }}</TButton>
        <TButton class="flex-fill" variant="danger" :loading="loading" @click="emit('confirm')">{{ confirmLabel }}</TButton>
      </div>
    </template>
  </TModal>
</template>
