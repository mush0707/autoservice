<script setup lang="ts">
/**
 * S5 — «Հանձնել» (B-WORK-23, B-EXIT-8, -10, the approved design D-AS-41): the question names the order («Հանձնե՞լ T-0016-ը»), the
 * car goes back to its client; the bill — the works and each line the warehouse issued with its amount, the total; what is
 * left out named in a warning — a request the warehouse never answered («պահեստը չի պատասխանել, չի մտնի հաշվի մեջ») and a
 * missing part already ordered; what happens next (the issued parts become a sale; a return starts from it). The main
 * «Հանձնել · 34 000 ֏» sends once; the answer closes the window and its toast names the sale with «Բացել վաճառքը»
 * (B-TOAST-10). md, a risky step's confirm: no outside close, nothing closes it while it runs (B-CONFIRM-7).
 */
import { computed, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { IconAlertTriangle } from '@tabler/icons-vue'
import { TButton, TModal, useMedia, useToasts, PHONE } from '@/ui'
import { useCs } from '@/clients/useCs'
import { handoverBill, saleHref } from '@/exit/logic'
import type { WorkOrderView } from '@/clients/types'

const props = defineProps<{ order: WorkOrderView }>()
const open = defineModel<boolean>('open', { default: false })
const { t, name, qty, dram, carTitle, can } = useCs()
const page = usePage()
const toasts = useToasts()
const phone = useMedia(PHONE)
const sending = ref(false)
const err = ref('')

const bill = computed(() => handoverBill(props.order.parts, props.order.works))
const car = computed(() => [carTitle(props.order.car), props.order.car.plate].filter(Boolean).join(' '))
const out = computed(() => [
  ...bill.value.unanswered.map((p) => ({ key: p.id, name: name(p.part), why: t('ex.ho.unanswered') })),
  ...bill.value.ordered.map((p) => ({ key: p.id, name: `${name(p.part)} · ${qty(p.missing, p.part.unit)}`, why: t('ex.ho.ordered', { order: p.order?.number ?? '' }) })),
])

function go() {
  if (sending.value) return
  sending.value = true
  err.value = ''
  const o = props.order
  router.put(`/service/${o.id}/handover`, {}, {
    preserveScroll: true,
    onSuccess: () => {
      const f = (page.props.flash ?? {}) as { sale?: { id: number; number: string } | null }
      open.value = false
      if (f.sale && can('warehouse.exit')) {
        const id = f.sale.id
        toasts.withAction('success', t('ex.ho.done', { number: o.number, sale: f.sale.number }), { label: t('ex.ho.openSale'), run: () => router.visit(saleHref(id)) })
      } else toasts.show('success', f.sale ? t('ex.ho.done', { number: o.number, sale: f.sale.number }) : t('ex.ho.doneNoSale', { number: o.number }))
    },
    onError: (e) => (err.value = e.status ?? Object.values(e)[0] ?? t('ex.failed')),
    onFinish: () => (sending.value = false),
  })
}
</script>

<template>
  <TModal v-model:open="open" :title="t('ex.ho.title', { number: order.number })" :close-on-outside="false" :persistent="sending">
    <div class="d-flex flex-column gap-3">
      <div>{{ t('ex.ho.lead', { car, client: order.client.name }) }}</div>
      <div class="tb-note-box tb-num tb-ex-bill">
        <span>{{ t('ex.ho.works', { n: order.works.length }) }}</span><span class="text-end text-nowrap">{{ dram(bill.worksSum) }}</span>
        <template v-for="p in bill.issued" :key="p.id">
          <span class="text-secondary">{{ name(p.part) }} · {{ qty(p.issued, p.part.unit) }}</span><span class="text-secondary text-end text-nowrap">{{ dram(p.amount) }}</span>
        </template>
        <span class="fw-bold fs-3 tb-totals-sum">{{ t('cs.service.total') }}</span><span class="fw-bold fs-3 text-end text-nowrap tb-totals-sum">{{ dram(bill.total) }}</span>
      </div>
      <div v-if="out.length" class="alert alert-warning m-0" role="status">
        <div class="d-flex gap-2">
          <IconAlertTriangle :size="20" class="flex-shrink-0" aria-hidden="true" />
          <div class="min-w-0">
            <div class="fw-bold">{{ t('ex.ho.notInBill') }}</div>
            <ul class="mb-0 mt-1 ps-3">
              <li v-for="o in out" :key="o.key"><span class="fw-medium">{{ o.name }}</span> — {{ o.why }}</li>
            </ul>
          </div>
        </div>
      </div>
      <div class="text-secondary">{{ bill.issued.length ? t('ex.ho.rest') : t('ex.ho.restNone') }}</div>
      <div v-if="err" class="text-danger small" role="alert">{{ err }}</div>
    </div>
    <template #footer="{ close }">
      <TButton autofocus :class="{ 'flex-fill': phone }" :disabled="sending" @click="close">{{ t('cs.service.close') }}</TButton>
      <TButton variant="main" :class="{ 'flex-fill': phone }" :loading="sending" @click="go">{{ t('ex.ho.ok', { total: dram(bill.total) }) }}</TButton>
    </template>
  </TModal>
</template>
