<script setup lang="ts">
/**
 * O4 — «Ակտիվացնել» (B-ORDER-4): the supplier's order number (the PO contract's «Contract No»; required, unique per
 * supplier — the refusal names the other order and links it) and, optionally, the contract's file (TFileDrop). A centred
 * short form (B-MODAL-2 md); it warns that the order becomes read-only. The server checks everything again; its refusals
 * land on their fields (G-UX-05). Dirty once something is typed or chosen (B-GUARD-2).
 */
import { computed, watch } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import { IconLock } from '@tabler/icons-vue'
import { TButton, TFileDrop, TInput, TModal, useToasts } from '@/ui'
import { useOrders } from './useOrders'

const props = defineProps<{ order: { id: number; number: string } }>()
const open = defineModel<boolean>('open', { default: false })
const { t } = useOrders()
const toasts = useToasts()
const form = useForm<{ supplier_order_no: string; file: File | null }>({ supplier_order_no: '', file: null })
watch(open, (o) => {
  if (!o) return
  form.reset()
  form.clearErrors()
})
const dirty = computed(() => !!form.supplier_order_no.trim() || !!form.file)
/** The refusal «… already exists: P-0007» names the other order: it becomes a link (the design's «P-0007 →»). */
const dup = computed(() => /P-\d{4,}/.exec(form.errors.supplier_order_no ?? '')?.[0] ?? null)
function save() {
  if (!form.supplier_order_no.trim()) {
    form.setError('supplier_order_no', t('orders.activate.errEmpty'))
    return
  }
  const no = form.supplier_order_no.trim().toUpperCase()
  form
    // a file goes as multipart: PHP 8.3 parses a multipart body only on POST, so the PUT is spoofed (`_method`)
    .transform((d) => ({ _method: 'put', supplier_order_no: d.supplier_order_no.trim(), ...(d.file ? { file: d.file } : {}) }))
    .post(`/orders/${props.order.id}/active`, {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => {
        toasts.show('success', t('orders.activate.done', { number: props.order.number, no }))
        open.value = false
      },
    })
}
watch(() => form.supplier_order_no, () => form.clearErrors('supplier_order_no'))
</script>

<template>
  <TModal v-model:open="open" :title="t('orders.activate.title', { number: order.number })" :dirty="dirty" :close-on-outside="false" :persistent="form.processing">
    <form id="tb-activate-form" class="d-flex flex-column gap-3" novalidate @submit.prevent="save">
      <div class="text-secondary">{{ t('orders.activate.lead') }}</div>
      <div>
        <TInput
          v-model="form.supplier_order_no"
          :label="t('orders.activate.supNo')"
          required
          placeholder="261210MS09688ED"
          autocomplete="off"
          class="mb-0 font-monospace"
          :error="form.errors.supplier_order_no"
          :hint="t('orders.activate.hint')"
        />
        <Link v-if="dup" :href="`/orders?q=${dup}`" class="font-monospace fw-medium small">{{ dup }} →</Link>
      </div>
      <TFileDrop v-model="form.file" :label="t('orders.activate.poOpt')" :text="t('orders.activate.poDrop')" accept=".xlsx,.xls,.pdf" :error="form.errors.file" />
      <div class="form-hint d-flex gap-2 align-items-center"><IconLock :size="16" aria-hidden="true" />{{ t('orders.activate.lockHint') }}</div>
      <!-- a step refused meanwhile (cancelled in another tab — B-CONFIRM-7, B-TOAST-3) -->
      <div v-if="(form.errors as Record<string, string>).status" class="alert alert-danger m-0" role="alert">{{ (form.errors as Record<string, string>).status }}</div>
    </form>
    <template #footer="{ close }">
      <TButton :disabled="form.processing" @click="close">{{ t('orders.cancelBtn') }}</TButton>
      <TButton variant="main" type="submit" form="tb-activate-form" :loading="form.processing">{{ t('orders.show.activate') }}</TButton>
    </template>
  </TModal>
</template>
