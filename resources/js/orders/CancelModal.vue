<script setup lang="ts">
/**
 * O6 — cancel an order (B-ORDER-5, B-CONFIRM-2…7): a destructive confirm that names the order in its title, says the
 * consequence, and asks the reason (required — said on its field, G-UX-05). «Փակել» bordered and focused (the safe answer),
 * «Չեղարկել պատվերը» outlined in danger (G-UX-17). It never closes on an outside press; while it runs nothing closes it.
 * The server refuses an order already in an invoice (D-AS-13 Q1) — the page does not offer it then (B-ORDER-6).
 */
import { watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { TButton, TModal, TTextarea, useToasts } from '@/ui'
import { useOrders } from './useOrders'

const props = defineProps<{ order: { id: number; number: string } }>()
const open = defineModel<boolean>('open', { default: false })
const { t } = useOrders()
const toasts = useToasts()
const form = useForm({ reason: '' })
watch(open, (o) => {
  if (!o) return
  form.reset()
  form.clearErrors()
})
watch(() => form.reason, () => form.clearErrors('reason'))
function go() {
  if (!form.reason.trim()) {
    form.setError('reason', t('orders.cancel.err'))
    return
  }
  form.put(`/orders/${props.order.id}/cancel`, {
    preserveScroll: true,
    onSuccess: () => {
      toasts.show('success', t('orders.cancel.done', { number: props.order.number }))
      open.value = false
    },
  })
}
</script>

<template>
  <TModal v-model:open="open" :title="t('orders.cancel.title', { number: order.number })" status="danger" :persistent="form.processing" :close-on-outside="false" :dirty="!!form.reason.trim()">
    <div class="d-flex flex-column gap-3">
      <div>{{ t('orders.cancel.text') }}</div>
      <TTextarea v-model="form.reason" :label="t('orders.cancel.reason')" required :rows="3" :placeholder="t('orders.cancel.placeholder')" :error="form.errors.reason" class="mb-0" />
      <div v-if="(form.errors as Record<string, string>).status" class="text-danger small" role="alert">{{ (form.errors as Record<string, string>).status }}</div>
    </div>
    <template #footer="{ close }">
      <TButton autofocus :disabled="form.processing" @click="close">{{ t('orders.close') }}</TButton>
      <TButton variant="danger" :loading="form.processing" @click="go">{{ t('orders.cancel.go') }}</TButton>
    </template>
  </TModal>
</template>
