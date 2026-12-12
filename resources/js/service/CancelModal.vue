<script setup lang="ts">
/**
 * S7 — cancel a work order (B-WORK-22, B-WORK-10, -16, B-EXIT-9, B-CONFIRM-2…7): a destructive confirm that names the order in its
 * title and the client and the car in its text, says what comes back — the reserved parts to their shelves, the waiting
 * requests withdrawn — and asks the reason (required, said on its field — G-UX-05). «Փակել» bordered and focused, «Չեղարկել
 * T-…» outlined in danger (G-UX-17); never closed by an outside press; nothing closes it while it runs.
 */
import { computed, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { IconArrowBackUp } from '@tabler/icons-vue'
import { TButton, TModal, TTextarea, useMedia, useToasts, PHONE } from '@/ui'
import { toMilli } from '@/warehouse/logic'
import { useCs } from '@/clients/useCs'
import type { WorkOrderView } from '@/clients/types'

const props = defineProps<{ order: WorkOrderView }>()
const open = defineModel<boolean>('open', { default: false })
const { t, name, qty, carTitle } = useCs()
const toasts = useToasts()
const phone = useMedia(PHONE)
const form = useForm({ reason: '' })
watch(open, (o) => {
  if (!o) return
  form.reset()
  form.clearErrors()
})
watch(() => form.reason, () => form.clearErrors('reason'))
const given = computed(() => props.order.parts.filter((p) => p.status === 'answered' && (toMilli(p.issued) ?? 0) > 0))
const waiting = computed(() => props.order.parts.filter((p) => p.status === 'requested'))
const back = computed(() =>
  [
    given.value.length ? t('cs.service.cancelGiven', { list: given.value.map((p) => `${name(p.part)} · ${qty(p.issued, p.part.unit)}`).join(', ') }) : '',
    waiting.value.length ? t('cs.service.cancelWaiting', { list: waiting.value.map((p) => name(p.part)).join(', ') }) : '',
  ].filter(Boolean).join(' '),
)
const carText = computed(() => [carTitle(props.order.car), props.order.car.plate].filter(Boolean).join(' '))
const errs = computed(() => form.errors as Record<string, string>)
function go() {
  if (!form.reason.trim()) {
    form.setError('reason', t('cs.service.cancelErr'))
    return
  }
  form.put(`/service/${props.order.id}/cancel`, {
    preserveScroll: true,
    onSuccess: () => {
      toasts.show('success', t('cs.service.cancelled', { number: props.order.number }))
      open.value = false
    },
  })
}
</script>

<template>
  <TModal v-model:open="open" :title="t('cs.service.cancelTitle', { number: order.number })" status="danger" :persistent="form.processing" :close-on-outside="false" :dirty="!!form.reason.trim()">
    <div class="d-flex flex-column gap-3">
      <div>{{ t('cs.service.cancelText', { client: order.client.name, car: carText }) }}</div>
      <div v-if="back" class="d-flex gap-2 align-items-start tb-note-box">
        <IconArrowBackUp :size="20" class="text-secondary flex-shrink-0" aria-hidden="true" />
        <div>{{ back }}</div>
      </div>
      <TTextarea v-model="form.reason" :label="t('cs.service.cancelReason')" required :rows="3" :placeholder="t('cs.service.cancelPh')" :error="errs.reason" class="mb-0" />
      <div v-if="errs.status" class="text-danger small" role="alert">{{ errs.status }}</div>
    </div>
    <template #footer="{ close }">
      <TButton autofocus :class="{ 'flex-fill': phone }" :disabled="form.processing" @click="close">{{ t('cs.service.close') }}</TButton>
      <TButton variant="danger" :class="{ 'flex-fill': phone }" :loading="form.processing" @click="go">{{ t('cs.service.cancelOk', { number: order.number }) }}</TButton>
    </template>
  </TModal>
</template>
