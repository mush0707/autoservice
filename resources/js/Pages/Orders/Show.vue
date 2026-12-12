<script setup lang="ts">
/**
 * Պատվերներ — O5, an order's page (the approved design D-AS-14): the header (its number, its status, the scenario and the
 * supplier; ← back and only the actions its status allows — B-ORDER-2, -5, -6: a draft edits, sends to waiting, cancels; a
 * waiting order edits, activates, cancels; an active one only cancels; once in an invoice the cancel stays disabled with
 * its reason; received and cancelled have none), a cancelled order's reason above all (B-ORDER-7). The steps line with who
 * and when (TSteps, B-ORDER-3); the lines — ordered, confirmed (the damaged in red under it), remaining (orange while
 * something is missing; «նորից պատվիրված» once carried), the invoice's price and amount with the total (D-AS-13 Q3); the
 * line's note (read-only from «active» — D-AS-4). The side: the data and the files (the PO contract — uploaded while the
 * order is active or in an invoice, downloaded always — O5). «Մնացած» on the lines' card opens O9. Desktop two columns,
 * the side first and one column below (B-PAGE-6).
 */
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { IconArrowLeft, IconBan, IconCircleCheck, IconDownload, IconFileSpreadsheet, IconInfoCircle, IconList, IconLock, IconPencil, IconSend, IconUpload } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TBadge, TButton, TEmptyState, TIconButton, TSteps, TTooltip, useMedia, useToasts, PHONE, TABLET, afterPress, type StepItem } from '@/ui'
import { fmtQty, fromMilli, toMilli } from '@/warehouse/logic'
import { INVOICED, fmtMoney, fileSize, orderActions, orderSteps, type OrderAction } from '@/orders/logic'
import StatusBadge from '@/orders/StatusBadge.vue'
import RemainingButton from '@/orders/RemainingButton.vue'
import RemainingModal from '@/orders/RemainingModal.vue'
import ActivateModal from '@/orders/ActivateModal.vue'
import CancelModal from '@/orders/CancelModal.vue'
import { useOrders } from '@/orders/useOrders'
import type { OrderView, RemainingLine } from '@/orders/types'

const props = defineProps<{ order: OrderView; remaining: RemainingLine[] }>()
const { t, en, can, statusText, partName, unit } = useOrders()
const toasts = useToasts()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)

const o = computed(() => props.order)
const inInvoice = computed(() => INVOICED.includes(o.value.status))
const scenarioText = computed(() => (en.value && o.value.scenario.name_en) || o.value.scenario.name_hy)
const supplierText = computed(() => o.value.supplier?.name ?? t('orders.noSupplier'))
const steps = computed<StepItem[]>(() =>
  orderSteps(o.value.history, o.value.status).map((s) => ({ key: s.status, label: statusText(s.status), who: s.who, when: s.at, current: s.current })),
)
const cancelled = computed(() => o.value.history.find((h) => h.to === 'cancelled') ?? null)

/* ── the lines ── */
const lines = computed(() =>
  o.value.lines.map((l) => {
    const rem = toMilli(l.remaining) ?? 0
    return {
      ...l,
      name: partName(l.part),
      models: (l.part.models ?? []).join(', '),
      qtyText: `${fmtQty(l.quantity)} ${unit(l.part.unit)}`,
      confText: inInvoice.value ? fmtQty(l.confirmed) : '—',
      remText: !inInvoice.value ? '—' : l.carried_to ? t('orders.show.reordered', { number: l.carried_to.number }) : fmtQty(l.remaining),
      remCls: inInvoice.value && rem > 0 && !l.carried_to ? 'text-orange fw-bold' : 'text-secondary',
      priceText: l.price ? fmtMoney(l.price.unit_price, l.price.currency) : '—',
      amountText: l.price ? fmtMoney(l.price.amount, l.price.currency) : '—',
      dmgText: l.damaged && (toMilli(l.damaged) ?? 0) > 0 ? t('orders.show.damaged', { n: fmtQty(l.damaged) }) : null,
    }
  }),
)
const totals = computed(() => {
  const sum = (k: 'quantity' | 'confirmed' | 'remaining') => fromMilli(o.value.lines.reduce((a, l) => a + (toMilli(l[k]) ?? 0), 0))
  const cur = o.value.lines.find((l) => l.price)?.price?.currency ?? null
  const amount = o.value.lines.reduce((a, l) => a + (l.price?.amount ?? 0), 0)
  return {
    qty: fmtQty(sum('quantity')),
    conf: inInvoice.value ? fmtQty(sum('confirmed')) : '—',
    rem: inInvoice.value ? fmtQty(fromMilli(o.value.lines.reduce((a, l) => a + (l.carried_to ? 0 : (toMilli(l.remaining) ?? 0)), 0))) : '—',
    amount: amount ? fmtMoney(amount, cur) : '—',
  }
})
const note = computed(() => {
  if (o.value.status === 'active') return { icon: IconLock, text: t('orders.show.noteActive') }
  if (o.value.status === 'waiting') return { icon: IconInfoCircle, text: t('orders.show.noteWait') }
  if (!inInvoice.value && o.value.status !== 'cancelled' && o.value.lines.length) return { icon: IconInfoCircle, text: t('orders.show.noteNoPrice') }
  return null
})

/* ── the actions (B-ORDER-2, -5, -6) ── */
const actions = computed(() => orderActions(o.value.status, can('orders.manage')))
const ACTION_ICON = { cancel: IconBan, edit: IconPencil, toWaiting: IconSend, activate: IconCircleCheck } as const
const label = (k: OrderAction) => ({ cancel: t('orders.show.cancel'), edit: t('orders.edit'), toWaiting: t('orders.form.sendWait'), activate: t('orders.show.activate') })[k]
const activateOpen = ref(false)
const cancelOpen = ref(false)
const remOpen = ref(false)
const sending = ref(false)
/** A step's or a file's refusal stays on the page, where it happened (B-TOAST-3, B-FILE-3). */
const stepErr = ref('')
const fileErr = ref('')
function act(k: OrderAction) {
  if (k === 'edit') afterPress(() => router.visit(`/orders/${o.value.id}/edit`))
  if (k === 'activate') activateOpen.value = true
  if (k === 'cancel') cancelOpen.value = true
  if (k === 'toWaiting') toWaiting()
}
/** A draft sent to waiting needs its supplier and a line: without them the form opens to add them (O2), the reason in
 *  a warning toast. */
function toWaiting() {
  stepErr.value = ''
  if (!o.value.supplier || !o.value.lines.length) {
    toasts.show('warning', !o.value.supplier ? t('orders.form.supplierErr') : t('orders.form.linesErr'))
    afterPress(() => router.visit(`/orders/${o.value.id}/edit`))
    return
  }
  if (sending.value) return
  sending.value = true
  router.put(`/orders/${o.value.id}/waiting`, {}, {
    preserveScroll: true,
    onSuccess: () => toasts.show('success', t('orders.form.sent', { number: o.value.number })),
    onError: (e) => (stepErr.value = Object.values(e)[0] ?? t('orders.failed')),
    onFinish: () => (sending.value = false),
  })
}
const back = () => afterPress(() => router.visit('/orders'))

/* ── the files ── */
const canUpload = computed(() => can('orders.manage') && ['active', 'pickup', 'at_customs'].includes(o.value.status))
const fileInput = ref<HTMLInputElement | null>(null)
const uploading = ref(false)
function upload(e: Event) {
  const el = e.target as HTMLInputElement
  const f = el.files?.[0]
  el.value = ''
  if (!f || uploading.value) return
  fileErr.value = ''
  uploading.value = true
  router.post(`/orders/${o.value.id}/files`, { file: f, kind: 'po_contract' }, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => toasts.show('success', t('orders.show.fileUploaded')),
    onError: (er) => (fileErr.value = er.file ?? Object.values(er)[0] ?? t('orders.failed')),
    onFinish: () => (uploading.value = false),
  })
}
const fileKind = (k: string) => (k === 'po_contract' ? t('orders.show.poContract') : t('orders.show.otherFile'))
</script>

<template>
  <Head :title="o.number" />
  <PageHeader :title="o.number" mono :sub="`${scenarioText} · ${supplierText}`" :crumbs="[{ label: t('nav.home'), to: '/admin' }, { label: t('orders.title'), to: '/orders' }, { label: o.number }]">
    <template #badge><StatusBadge :status="o.status" /></template>
    <template #actions>
      <TIconButton :icon="IconArrowLeft" :label="t('orders.back')" @click="back" />
      <template v-for="a in actions" :key="a.key + a.disabled">
        <TTooltip v-if="a.disabled" :text="t('orders.show.cancelOff', { invoice: o.invoice?.number ?? '' })" focusable>
          <TButton :variant="a.variant" :icon="ACTION_ICON[a.key]" disabled>{{ label(a.key) }}</TButton>
        </TTooltip>
        <TButton v-else :variant="a.variant" :icon="ACTION_ICON[a.key]" :loading="a.key === 'toWaiting' && sending" :class="{ 'flex-fill': phone }" @click="act(a.key)">{{ label(a.key) }}</TButton>
      </template>
    </template>
  </PageHeader>
  <div class="page-body">
    <div class="container-xl">
      <div v-if="o.status === 'cancelled'" class="alert alert-danger mb-3" role="status">
        <div class="d-flex gap-2">
          <IconBan :size="20" class="flex-shrink-0" aria-hidden="true" />
          <div>
            <div class="fw-bold">{{ t('orders.show.cancelledTitle') }} · <span class="fw-normal">{{ cancelled?.who }} · <span class="tb-num">{{ cancelled?.at }}</span></span></div>
            <div>{{ t('orders.show.reason', { reason: o.cancel_reason ?? '' }) }}</div>
          </div>
        </div>
      </div>

      <div v-if="stepErr" class="alert alert-danger mb-3" role="alert">{{ stepErr }}</div>
      <div class="tb-split">
        <div class="tb-split-main">
          <div class="card">
            <div class="card-header"><h3 class="card-title">{{ t('orders.show.progress') }}</h3></div>
            <div class="card-body"><TSteps :steps="steps" :label="t('orders.show.progress')" :vertical="phone" /></div>
          </div>

          <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
              <h3 class="card-title">{{ t('orders.show.lines') }}</h3>
              <span class="badge bg-secondary-lt tb-num">{{ o.lines.length }}</span>
              <div class="ms-auto"><RemainingButton :count="remaining.length" @open="remOpen = true" /></div>
            </div>
            <TEmptyState v-if="!o.lines.length" :icon="IconList" :title="t('orders.form.noLines')" :text="t('orders.show.noLinesOrder')">
              <TButton v-if="can('orders.manage') && ['draft', 'waiting'].includes(o.status)" :icon="IconPencil" @click="act('edit')">{{ t('orders.edit') }}</TButton>
            </TEmptyState>
            <div v-else-if="desktop" class="table-responsive">
              <table class="table table-vcenter card-table m-0">
                <thead>
                  <tr>
                    <th style="width: 34%">{{ t('orders.show.part') }}</th>
                    <th class="text-end" style="width: 11%">{{ t('orders.show.ordered') }}</th>
                    <th class="text-end" style="width: 11%">{{ t('orders.show.confirmed') }}</th>
                    <th class="text-end" style="width: 11%">{{ t('orders.show.remaining') }}</th>
                    <th class="text-end" style="width: 15%">{{ t('orders.show.unitPrice') }}</th>
                    <th class="text-end" style="width: 18%">{{ t('orders.show.amount') }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="l in lines" :key="l.id">
                    <td><div class="fw-medium lh-sm">{{ l.name }}</div><div class="small"><span class="font-monospace">{{ l.part.oem_code }}</span><span v-if="l.models" class="text-secondary"> · {{ l.models }}</span></div></td>
                    <td class="text-end tb-num text-nowrap">{{ l.qtyText }}</td>
                    <td class="text-end tb-num text-nowrap">{{ l.confText }}<div v-if="l.dmgText"><TBadge tone="red">{{ l.dmgText }}</TBadge></div></td>
                    <td class="text-end tb-num text-nowrap" :class="l.remCls">{{ l.remText }}</td>
                    <td class="text-end tb-num text-nowrap">{{ l.priceText }}</td>
                    <td class="text-end tb-num text-nowrap">{{ l.amountText }}</td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr>
                    <th scope="row" class="text-start">{{ t('orders.show.total') }}</th>
                    <td class="text-end tb-num fw-bold">{{ totals.qty }}</td>
                    <td class="text-end tb-num fw-bold">{{ totals.conf }}</td>
                    <td class="text-end tb-num fw-bold">{{ totals.rem }}</td>
                    <td />
                    <td class="text-end tb-num fw-bold text-nowrap">{{ totals.amount }}</td>
                  </tr>
                </tfoot>
              </table>
            </div>
            <div v-else-if="tablet" class="table-responsive">
              <table class="table table-vcenter card-table m-0">
                <thead>
                  <tr>
                    <th style="width: 40%">{{ t('orders.show.part') }}</th>
                    <th class="text-end" style="width: 14%">{{ t('orders.show.ordered') }}</th>
                    <th class="text-end" style="width: 14%">{{ t('orders.show.confirmed') }}</th>
                    <th class="text-end" style="width: 14%">{{ t('orders.show.remaining') }}</th>
                    <th class="text-end" style="width: 18%">{{ t('orders.show.amount') }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="l in lines" :key="l.id">
                    <td><div class="fw-medium lh-sm">{{ l.name }}</div><div class="font-monospace small">{{ l.part.oem_code }}</div></td>
                    <td class="text-end tb-num">{{ fmtQty(l.quantity) }}</td>
                    <td class="text-end tb-num">{{ l.confText }}<div v-if="l.dmgText"><TBadge tone="red">{{ l.dmgText }}</TBadge></div></td>
                    <td class="text-end tb-num" :class="l.remCls">{{ l.remText }}</td>
                    <td class="text-end tb-num text-nowrap">{{ l.amountText }}<div v-if="l.price" class="text-secondary small">× {{ l.priceText }}</div></td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr>
                    <th scope="row" class="text-start">{{ t('orders.show.total') }}</th>
                    <td class="text-end tb-num fw-bold">{{ totals.qty }}</td>
                    <td class="text-end tb-num fw-bold">{{ totals.conf }}</td>
                    <td class="text-end tb-num fw-bold">{{ totals.rem }}</td>
                    <td class="text-end tb-num fw-bold text-nowrap">{{ totals.amount }}</td>
                  </tr>
                </tfoot>
              </table>
            </div>
            <template v-else>
              <div class="list-group list-group-flush">
                <div v-for="l in lines" :key="l.id" class="list-group-item">
                  <div class="fw-medium lh-sm">{{ l.name }}</div>
                  <div class="font-monospace small">{{ l.part.oem_code }}</div>
                  <div class="d-grid gap-2 tb-num mt-2" style="grid-template-columns: repeat(3, minmax(0, 1fr))">
                    <div><div class="text-secondary small">{{ t('orders.show.ordered') }}</div><div class="fw-medium">{{ fmtQty(l.quantity) }}</div></div>
                    <div><div class="text-secondary small">{{ t('orders.show.confirmed') }}</div><div class="fw-medium">{{ l.confText }}</div></div>
                    <div><div class="text-secondary small">{{ t('orders.show.remaining') }}</div><div class="fw-medium" :class="l.remCls">{{ l.remText }}</div></div>
                  </div>
                  <div v-if="l.price" class="tb-num text-secondary small mt-1">{{ l.priceText }} × {{ l.confText }} = <span class="text-body fw-medium">{{ l.amountText }}</span></div>
                  <div v-if="l.dmgText" class="mt-1"><TBadge tone="red">{{ l.dmgText }}</TBadge></div>
                </div>
              </div>
              <div class="card-footer tb-num d-flex justify-content-between"><span class="fw-bold">{{ t('orders.show.total') }}</span><span class="fw-bold">{{ totals.amount }}</span></div>
            </template>
            <div v-if="note" class="card-footer text-secondary small d-flex gap-2 align-items-center"><component :is="note.icon" :size="16" aria-hidden="true" />{{ note.text }}</div>
          </div>
        </div>

        <div class="tb-split-side">
          <div class="card">
            <div class="card-body">
              <div class="datagrid" style="--tblr-datagrid-item-width: 9rem">
                <div class="datagrid-item"><div class="datagrid-title">{{ t('orders.show.supplier') }}</div><div class="datagrid-content" :class="{ 'text-secondary fst-italic': !o.supplier }">{{ supplierText }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">{{ t('orders.show.scenario') }}</div><div class="datagrid-content">{{ scenarioText }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">{{ t('orders.show.supNo') }}</div><div class="datagrid-content font-monospace">{{ o.supplier_order_no ?? '—' }}</div></div>
                <div class="datagrid-item">
                  <div class="datagrid-title">{{ t('orders.show.invoice') }}</div>
                  <div class="datagrid-content"><Link v-if="o.invoice" :href="`/orders/invoices/${o.invoice.id}`" class="font-monospace">{{ o.invoice.number }}</Link><span v-else class="text-secondary">—</span></div>
                </div>
                <div class="datagrid-item"><div class="datagrid-title">{{ t('orders.show.created') }}</div><div class="datagrid-content tb-num">{{ o.history[0]?.at ?? o.created_at }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">{{ t('orders.show.createdBy') }}</div><div class="datagrid-content">{{ o.created_by ?? '—' }}</div></div>
              </div>
            </div>
          </div>
          <div class="card">
            <div class="card-header"><h3 class="card-title">{{ t('orders.show.files') }}</h3></div>
            <div v-if="o.files.length" class="list-group list-group-flush">
              <div v-for="f in o.files" :key="f.id" class="list-group-item d-flex gap-2 align-items-center">
                <IconFileSpreadsheet :size="24" class="text-secondary flex-shrink-0" aria-hidden="true" />
                <div class="flex-fill min-w-0">
                  <div class="font-monospace fw-medium small tb-break">{{ f.original_name }}</div>
                  <div class="text-secondary small tb-num">{{ fileKind(f.kind) }} · {{ fileSize(f.size) }} · {{ f.at.slice(0, 10) }}</div>
                </div>
                <a v-press :href="`/orders/${o.id}/files/${f.id}`" class="btn btn-icon btn-quiet" :aria-label="t('orders.download')" :title="t('orders.download')" download><IconDownload :size="18" /></a>
              </div>
            </div>
            <div v-if="!o.files.length || canUpload" class="card-body d-flex flex-column gap-2 align-items-start">
              <div v-if="!o.files.length" class="text-secondary">{{ canUpload || INVOICED.includes(o.status) ? t('orders.show.noPo') : t('orders.show.noPoLater') }}</div>
              <template v-if="canUpload">
                <input ref="fileInput" type="file" class="visually-hidden" accept=".xlsx,.xls,.pdf,.doc,.docx,.jpg,.jpeg,.png" tabindex="-1" aria-hidden="true" @change="upload" />
                <TButton :icon="IconUpload" :loading="uploading" @click="fileInput?.click()">{{ t('orders.show.uploadPo') }}</TButton>
                <div v-if="fileErr" class="invalid-feedback d-block" role="alert">{{ fileErr }}</div>
              </template>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <ActivateModal v-model:open="activateOpen" :order="o" />
  <CancelModal v-model:open="cancelOpen" :order="o" />
  <RemainingModal v-model:open="remOpen" :number="o.number" :lines="remaining" />
</template>
