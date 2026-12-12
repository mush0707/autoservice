<script setup lang="ts">
/**
 * The header's «Հեռացնել փորձնական տվյալները» (AS-026, D-AS-53; B-DEMO-6, -7): shown only to the holder of
 * `system.demo.purge` while demo rows exist (the shared `demoRows`). On a desktop an outlined danger button with its icon and
 * text; in the phone and tablet top bar the icon alone, named by its label (B-ICON-1, -3), at the bar's height (B-LAYOUT-7).
 * It opens the kit's destructive confirm naming the counts per kind and what stays (B-CONFIRM-2, -4, -5); while it runs
 * nothing closes it (B-CONFIRM-7); a refusal stays in it with its reason (B-TOAST-3); a success closes it and the toast
 * gives the counts — the button is gone with the demo.
 */
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useForm, usePage } from '@inertiajs/vue3'
import { IconDatabaseX } from '@tabler/icons-vue'
import { TButton, TConfirmDialog, TIconButton, useToasts } from '@/ui'
import { demoLines, demoShown, type DemoRows } from './demo'

defineProps<{ compact?: boolean }>()
const { t } = useI18n()
const page = usePage()
const toasts = useToasts()
const rows = computed(() => page.props.demoRows as DemoRows | null | undefined)
const shown = computed(() => demoShown(rows.value))
const lines = computed(() => (rows.value ? demoLines(rows.value, (k, n) => t(`demo.count.${k}`, { n }, n)) : []))
const open = ref(false)
const form = useForm({})
const error = computed(() => (form.errors as Record<string, string>).demo)

function ask() {
  form.clearErrors()
  open.value = true
}
function purge() {
  if (form.processing) return
  form.delete('/demo-data', {
    preserveScroll: true,
    onSuccess: () => {
      const flash = page.props.flash as { type?: 'success' | 'info'; message?: string } | null
      if (flash?.message) toasts.show(flash.type === 'info' ? 'info' : 'success', flash.message)
      open.value = false
    },
  })
}
</script>

<template>
  <template v-if="shown">
    <TIconButton v-if="compact" class="tb-bar-control" variant="danger" :icon="IconDatabaseX" :label="t('demo.button')" @click="ask" />
    <TButton v-else class="tb-bar-control" variant="danger" :icon="IconDatabaseX" @click="ask">{{ t('demo.button') }}</TButton>
  </template>
  <TConfirmDialog v-model:open="open" :title="t('demo.title')" :confirm-label="t('demo.confirm')" :loading="form.processing" @confirm="purge">
    <div class="text-secondary">{{ t('demo.text') }}</div>
    <ul class="list-unstyled my-2 fw-medium">
      <li v-for="l in lines" :key="l">{{ l }}</li>
    </ul>
    <div class="text-secondary small">{{ t('demo.kept') }}</div>
    <div v-if="error" class="text-danger mt-2 text-start" role="alert">{{ error }}</div>
  </TConfirmDialog>
</template>
