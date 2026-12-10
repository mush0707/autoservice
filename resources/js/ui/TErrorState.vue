<script setup lang="ts">
/** A failed load says what to do (G-UX-05) and offers «Կրկին փորձել». A sad face is allowed here (PX-18). */
import { useI18n } from 'vue-i18n'
import { IconMoodSad, IconRefresh } from '@tabler/icons-vue'
import TButton from './TButton.vue'
defineProps<{ title?: string; text?: string; retrying?: boolean }>()
const emit = defineEmits<{ retry: [] }>()
const { t } = useI18n()
</script>

<template>
  <div class="empty" role="alert">
    <div class="empty-icon text-danger"><IconMoodSad :size="40" stroke-width="1.5" aria-hidden="true" /></div>
    <p class="empty-title">{{ title ?? t('ui.errorTitle') }}</p>
    <p class="empty-subtitle text-secondary">{{ text ?? t('ui.errorText') }}</p>
    <div class="empty-action">
      <TButton :icon="IconRefresh" :loading="retrying" @click="emit('retry')">{{ t('ui.retry') }}</TButton>
    </div>
  </div>
</template>
