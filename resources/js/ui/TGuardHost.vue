<script setup lang="ts">
/** The unsaved-changes confirm (B-GUARD-1): mounted once by the app; the only layer allowed above a window
 *  besides a destructive confirm (B-MODAL-10). «Մնալ» is the safe answer and takes the focus (B-CONFIRM-5). */
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useGuard } from '@/stores/guard'
import TModal from './TModal.vue'
import TButton from './TButton.vue'

const guard = useGuard()
const { t } = useI18n()
const open = computed({
  get: () => guard.open,
  set: (v: boolean) => {
    if (!v && guard.open) guard.answer(false)
  },
})
</script>

<template>
  <TModal v-model:open="open" :title="t('ui.guard.title')" size="sm" status="warning" layer="confirm" :close-on-outside="false">
    <p class="m-0 text-secondary">{{ t('ui.guard.text') }}</p>
    <template #footer>
      <div class="w-100 d-flex flex-wrap gap-2">
        <TButton class="flex-fill" autofocus @click="guard.answer(false)">{{ t('ui.guard.stay') }}</TButton>
        <TButton class="flex-fill" variant="danger" @click="guard.answer(true)">{{ guard.leaving ? t('ui.guard.leave') : t('ui.guard.discard') }}</TButton>
      </div>
    </template>
  </TModal>
</template>
