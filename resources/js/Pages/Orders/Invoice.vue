<script setup lang="ts">
/**
 * Պատվերներ — O8, an invoice's page (the approved design D-AS-14): its number, its status, the supplier and the currency;
 * ← back, the file's download and the one step its status allows (B-INVOICE-9): «Հասել է մաքսային» (orders.manage, a
 * confirm naming every order it moves) and «Ստացված» (orders.receive). The steps line with who and when; the damaged once
 * received; every row — the ignored ones muted with their reason and counted nowhere (D-AS-12, B-INVOICE-5); the side: the
 * data, its orders (links, their status) and the file.
 * «Ստացված» stays on this page (B-INVOICE-6…8 — the storekeeper walks the whole list on a tablet): each counted row gets a
 * «Վթարված» stepper (0 … the row's quantity, empty = 0; a wrong number said under it and the save kept off), its row tinted
 * while it holds a damaged quantity, «Պահեստ կմտնի» beside; the sticky foot says «Պահեստ կմտնի 187 · Վթարված 3»; one confirm
 * names the orders and the numbers, then one request; the good quantity goes into the warehouse with no place, the damaged
 * into their own list. Afterwards the page says what entered and offers «Դասավորել Պահեստում» (O12).
 */
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { IconAlertTriangle, IconArrowLeft, IconBan, IconBuildingBank, IconCircleCheck, IconDownload, IconFileSpreadsheet, IconInfoCircle, IconPackageImport } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TBadge, TButton, TIconButton, TModal, TSteps, useGuard, useMedia, useToasts, useUnsavedGuard, PHONE, TABLET, afterPress, type StepItem } from '@/ui'
import QtyStepper from '@/warehouse/QtyStepper.vue'
import { fmtQty, fromMilli, toMilli } from '@/warehouse/logic'
import { damagedPayload, damagedProblem, fileSize, fmtMoney, invoiceStep, invoiceSteps, receiveSummary } from '@/orders/logic'
import StatusBadge from '@/orders/StatusBadge.vue'
import { useOrders } from '@/orders/useOrders'
import type { InvoiceView } from '@/orders/types'

const props = defineProps<{ invoice: InvoiceView }>()
const { t, can, statusText, partName, wholeErr } = useOrders()
const toasts = useToasts()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)

const inv = computed(() => props.invoice)
const cur = computed(() => inv.value.currency)
const steps = computed<StepItem[]>(() =>
  invoiceSteps(inv.value.history, inv.value.status).map((s) => ({ key: s.status, label: statusText(s.status), who: s.who, when: s.at, current: s.current })),
)
const next = computed(() => {
  const s = invoiceStep(inv.value.status)
  return s && can(s.permission) ? s : null
})
const orderList = computed(() => inv.value.orders.map((o) => o.number).join(', '))

/* ── the rows: the counted first, the ignored after (B-INVOICE-5) ── */
const rows = computed(() =>
  [...inv.value.lines]
    .sort((a, b) => Number(a.is_ignored) - Number(b.is_ignored))
    .map((l) => ({
      ...l,
      desc: l.description || (l.part ? partName(l.part) : ''),
      qtyText: fmtQty(l.quantity),
      priceText: fmtMoney(l.unit_price, cur.value, false),
      amountText: l.is_ignored ? '—' : fmtMoney(l.amount, cur.value, false),
    })),
)
const damaged = computed(() => inv.value.lines.filter((l) => l.damaged && (toMilli(l.damaged) ?? 0) > 0))
const damagedMilli = computed(() => damaged.value.reduce((a, l) => a + (toMilli(l.damaged) ?? 0), 0))
const damagedTotal = computed(() => fmtQty(fromMilli(damagedMilli.value)))
/** What entered the warehouse: the counted rows less the damaged (B-INVOICE-8). */
const goodIn = computed(() => fmtQty(fromMilli((toMilli(inv.value.totals.quantity) ?? 0) - damagedMilli.value)))

/* ── «Ստացված» (B-INVOICE-6…8) ── */
const receiving = ref(false)
const dmg = ref<Record<number, string>>({})
const counted = computed(() => inv.value.lines.filter((l) => !l.is_ignored))
const summary = computed(() => receiveSummary(inv.value.lines, dmg.value))
const serverErr = ref<Record<string, string>>({})
const rowErr = (l: { id: number; quantity: string; part: { unit: string } | null }) => {
  const p = damagedProblem(dmg.value[l.id], l.quantity, l.part?.unit)
  if (p === 'whole') return wholeErr(l.part!.unit) // D-AS-16
  if (p === 'over') return t('orders.inv.damagedOver', { n: fmtQty(l.quantity) })
  if (p === 'invalid') return t('orders.inv.damagedInvalid', { n: fmtQty(l.quantity) })
  return serverErr.value[`damaged.${l.id}`]
}
const goodOf = (l: { id: number; quantity: string; part: { unit: string } | null }) =>
  damagedProblem(dmg.value[l.id], l.quantity, l.part?.unit) ? '—' : fmtQty(fromMilli((toMilli(l.quantity) ?? 0) - (toMilli(dmg.value[l.id] || '0') ?? 0)))
const hasDmg = (id: number) => (toMilli(dmg.value[id] || '0') ?? 0) > 0
const recvDirty = computed(() => receiving.value && Object.values(dmg.value).some((v) => (toMilli(v) ?? 0) > 0))
const guard = useUnsavedGuard(recvDirty)
const guardQ = useGuard()
function startReceive() {
  dmg.value = Object.fromEntries(counted.value.map((l) => [l.id, '0']))
  serverErr.value = {}
  receiving.value = true
}
/** B-GUARD-2: typed damaged quantities are never dropped without the question. */
async function stopReceive() {
  if (recvDirty.value && !(await guardQ.ask())) return
  receiving.value = false
  dmg.value = {}
}
const sumText = computed(() => t('orders.inv.recvSum', { good: fmtQty(fromMilli(summary.value.good)), bad: fmtQty(fromMilli(summary.value.bad)) }))

/* ── the confirms ── */
const customsOpen = ref(false)
const recvOpen = ref(false)
const busy = ref(false)
/** A step's refusal stays in its confirm (B-CONFIRM-7, B-TOAST-3), never only a toast. */
const stepErr = ref('')
function step() {
  stepErr.value = ''
  if (next.value?.key === 'customs') customsOpen.value = true
  else if (next.value?.key === 'receive') startReceive()
}
function customs() {
  busy.value = true
  router.put(`/orders/invoices/${inv.value.id}/customs`, {}, {
    preserveScroll: true,
    onSuccess: () => {
      customsOpen.value = false
      toasts.show('success', t('orders.inv.customsDone'))
    },
    onError: (e) => (stepErr.value = Object.values(e)[0] ?? t('orders.failed')),
    onFinish: () => (busy.value = false),
  })
}
function askReceive() {
  if (summary.value.problems) return
  stepErr.value = ''
  recvOpen.value = true
}
function receive() {
  busy.value = true
  const good = fmtQty(fromMilli(summary.value.good))
  const bad = fmtQty(fromMilli(summary.value.bad))
  router.put(`/orders/invoices/${inv.value.id}/received`, { damaged: damagedPayload(dmg.value) }, {
    preserveScroll: true,
    onSuccess: () => {
      guard.release()
      recvOpen.value = false
      receiving.value = false
      toasts.show('success', t('orders.inv.recvDone', { good, bad }))
    },
    onError: (e) => {
      serverErr.value = e
      const other = Object.entries(e).find(([k]) => !k.startsWith('damaged.'))
      // a row's refusal stands under its row (the confirm closes to show it); any other stays in the confirm
      if (other) stepErr.value = other[1]
      else recvOpen.value = false
    },
    onFinish: () => (busy.value = false),
  })
}
const back = () => afterPress(() => router.visit('/orders'))
</script>

<template>
  <Head :title="t('orders.inv.title', { number: inv.number })" />
  <PageHeader
    :title="inv.number"
    mono
    :sub="t('orders.inv.sub', { supplier: inv.supplier.name, currency: inv.currency })"
    :crumbs="[{ label: t('nav.home'), to: '/admin' }, { label: t('orders.title'), to: '/orders' }, { label: t('orders.inv.title', { number: inv.number }) }]"
  >
    <template #badge><StatusBadge :status="inv.status" /></template>
    <template v-if="!receiving" #actions>
      <TIconButton :icon="IconArrowLeft" :label="t('orders.back')" @click="back" />
      <a v-press :href="`/orders/invoices/${inv.id}/file`" class="btn btn-quiet" :class="{ 'flex-fill': phone }" download>
        <IconDownload class="icon" :size="18" aria-hidden="true" />{{ t('orders.inv.downloadFile') }}
      </a>
      <TButton v-if="next" variant="main" :class="{ 'flex-fill': phone }" :icon="next.key === 'customs' ? IconBuildingBank : IconPackageImport" @click="step">
        {{ next.key === 'customs' ? t('orders.inv.toCustoms') : t('orders.inv.receive') }}
      </TButton>
    </template>
  </PageHeader>
  <div class="page-body">
    <div class="container-xl">
      <div v-if="receiving" class="alert alert-info mb-3" role="status">
        <div class="d-flex gap-2"><IconInfoCircle :size="20" class="flex-shrink-0" aria-hidden="true" /><div><div class="fw-bold">{{ t('orders.inv.recvTitle') }}</div><div>{{ t('orders.inv.recvLead') }}</div></div></div>
      </div>
      <div v-else-if="inv.status === 'received'" class="alert alert-success mb-3" role="status">
        <div class="d-flex gap-2 align-items-start">
          <IconCircleCheck :size="20" class="flex-shrink-0" aria-hidden="true" />
          <div class="flex-fill"><div class="fw-bold">{{ t('orders.inv.doneTitle', { good: goodIn, bad: damagedTotal }) }}</div><div>{{ t('orders.inv.doneHint') }}</div></div>
          <Link v-if="can('warehouse.view')" v-press href="/warehouse?place=none" class="btn btn-sm btn-quiet flex-shrink-0">{{ t('orders.inv.sortInWh') }}</Link>
        </div>
      </div>

      <div class="tb-split">
        <div class="tb-split-main">
          <div v-if="!receiving" class="card">
            <div class="card-header d-flex flex-wrap gap-2">
              <h3 class="card-title">{{ t('orders.inv.progress') }}</h3>
              <span class="text-secondary small ms-auto">{{ t('orders.inv.stepsNote') }}</span>
            </div>
            <div class="card-body"><TSteps :steps="steps" :label="t('orders.inv.progress')" :vertical="phone" /></div>
          </div>

          <div v-if="!receiving && damaged.length" class="card">
            <div class="card-header"><h3 class="card-title">{{ t('orders.inv.damaged') }}</h3><TBadge tone="red" class="ms-2 tb-num">{{ damagedTotal }}</TBadge></div>
            <div class="list-group list-group-flush">
              <div v-for="l in damaged" :key="l.id" class="list-group-item d-flex gap-3 align-items-center">
                <IconAlertTriangle :size="20" class="text-red flex-shrink-0" aria-hidden="true" />
                <div class="flex-fill min-w-0"><div class="fw-medium">{{ l.description || (l.part ? partName(l.part) : '') }}</div><div class="small"><span class="font-monospace">{{ l.code }}</span><span class="text-secondary"> · {{ l.order?.number }}</span></div></div>
                <div class="tb-num fw-bold text-nowrap">{{ fmtQty(l.damaged) }}</div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
              <h3 class="card-title">{{ t('orders.inv.rows') }}</h3>
              <span class="badge bg-secondary-lt tb-num">{{ inv.lines.length }}</span>
              <span v-if="inv.totals.ignored && !receiving" class="text-secondary small ms-auto">{{ t('orders.inv.ignoredN', { n: inv.totals.ignored }) }}</span>
            </div>

            <!-- the receive list (B-INVOICE-6, -7) -->
            <template v-if="receiving">
              <div v-if="!phone" class="table-responsive">
                <table class="table table-vcenter card-table m-0">
                  <thead>
                    <tr>
                      <th style="width: 40%">{{ t('orders.show.part') }} · {{ t('orders.inv.colCode') }}</th>
                      <th style="width: 12%">{{ t('orders.inv.colOrder') }}</th>
                      <th class="text-end" style="width: 10%">{{ t('orders.inv.colQty') }}</th>
                      <th style="width: 24%">{{ t('orders.inv.colDamaged') }}</th>
                      <th class="text-end" style="width: 14%">{{ t('orders.inv.colToWh') }}</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="l in counted" :key="l.id" :class="{ 'tb-row-damaged': hasDmg(l.id) && !rowErr(l) }">
                      <td><div class="fw-medium lh-sm">{{ l.description || (l.part ? partName(l.part) : '') }}</div><div class="font-monospace small">{{ l.code }}</div></td>
                      <td class="font-monospace">{{ l.order?.number }}</td>
                      <td class="text-end tb-num">{{ fmtQty(l.quantity) }}</td>
                      <td><QtyStepper v-model="dmg[l.id]!" :unit="l.part?.unit ?? 'հատ'" :label="t('orders.inv.colDamaged')" hide-label :min="0" :error="rowErr(l)" /></td>
                      <td class="text-end tb-num fw-bold">{{ goodOf(l) }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div v-else class="list-group list-group-flush">
                <div v-for="l in counted" :key="l.id" class="list-group-item" :class="{ 'tb-row-damaged': hasDmg(l.id) && !rowErr(l) }">
                  <div class="d-flex gap-2 align-items-baseline"><div class="fw-medium flex-fill lh-sm">{{ l.description || (l.part ? partName(l.part) : '') }}</div><div class="tb-num fw-bold">{{ fmtQty(l.quantity) }}</div></div>
                  <div class="small"><span class="font-monospace">{{ l.code }}</span><span class="text-secondary"> · {{ l.order?.number }}</span></div>
                  <div class="mt-2"><QtyStepper v-model="dmg[l.id]!" :unit="l.part?.unit ?? 'հատ'" :label="t('orders.inv.colDamaged')" :min="0" :error="rowErr(l)" /></div>
                </div>
              </div>
            </template>

            <!-- every row (B-INVOICE-5) -->
            <div v-else-if="desktop" class="table-responsive">
              <table class="table table-vcenter card-table m-0">
                <thead>
                  <tr>
                    <th style="width: 11%">{{ t('orders.inv.colOrder') }}</th>
                    <th style="width: 19%">{{ t('orders.inv.colCode') }}</th>
                    <th style="width: 30%">{{ t('orders.show.part') }}</th>
                    <th class="text-end" style="width: 9%">{{ t('orders.inv.colQty') }}</th>
                    <th class="text-end" style="width: 11%">{{ t('orders.show.unitPrice') }}</th>
                    <th class="text-end" style="width: 13%">{{ t('orders.show.amount') }}</th>
                    <th style="width: 7%">{{ t('orders.inv.colCase') }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="r in rows" :key="r.id" :class="{ 'tb-row-ignored': r.is_ignored }">
                    <td><Link v-if="r.order" :href="`/orders/${r.order.id}`" class="font-monospace fw-medium">{{ r.order.number }}</Link><span v-else class="text-secondary">—</span></td>
                    <td><span class="font-monospace small text-nowrap">{{ r.code }}</span></td>
                    <td><div class="lh-sm">{{ r.desc }}</div><div v-if="r.reason" class="small d-flex gap-1 align-items-center mt-1"><IconBan :size="14" aria-hidden="true" />{{ r.reason }}</div></td>
                    <td class="text-end tb-num">{{ r.qtyText }}</td>
                    <td class="text-end tb-num text-nowrap">{{ r.priceText }}</td>
                    <td class="text-end tb-num text-nowrap">{{ r.amountText }}</td>
                    <td class="font-monospace text-secondary small">{{ r.case_no }}</td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr>
                    <th scope="row" class="text-start">{{ t('orders.show.total') }}</th>
                    <td />
                    <td class="text-secondary small">{{ t('orders.inv.ignoredNotCounted') }}</td>
                    <td class="text-end tb-num fw-bold">{{ fmtQty(inv.totals.quantity) }}</td>
                    <td />
                    <td class="text-end tb-num fw-bold text-nowrap">{{ fmtMoney(inv.totals.amount, cur) }}</td>
                    <td />
                  </tr>
                </tfoot>
              </table>
            </div>
            <div v-else-if="tablet" class="table-responsive">
              <table class="table table-vcenter card-table m-0">
                <thead>
                  <tr>
                    <th style="width: 56%">{{ t('orders.show.part') }} · {{ t('orders.inv.colCode') }}</th>
                    <th style="width: 14%">{{ t('orders.inv.colOrder') }}</th>
                    <th class="text-end" style="width: 12%">{{ t('orders.inv.colQty') }}</th>
                    <th class="text-end" style="width: 18%">{{ t('orders.show.amount') }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="r in rows" :key="r.id" :class="{ 'tb-row-ignored': r.is_ignored }">
                    <td><div class="lh-sm">{{ r.desc }}</div><div class="font-monospace small">{{ r.code }}</div><div v-if="r.reason" class="small d-flex gap-1 align-items-center"><IconBan :size="14" aria-hidden="true" />{{ r.reason }}</div></td>
                    <td><Link v-if="r.order" :href="`/orders/${r.order.id}`" class="font-monospace fw-medium">{{ r.order.number }}</Link><span v-else class="text-secondary">—</span></td>
                    <td class="text-end tb-num">{{ r.qtyText }}</td>
                    <td class="text-end tb-num text-nowrap">{{ r.amountText }}<div class="text-secondary small">× {{ r.priceText }}</div></td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr>
                    <th scope="row" class="text-start">{{ t('orders.show.total') }}</th>
                    <td />
                    <td class="text-end tb-num fw-bold">{{ fmtQty(inv.totals.quantity) }}</td>
                    <td class="text-end tb-num fw-bold text-nowrap">{{ fmtMoney(inv.totals.amount, cur) }}</td>
                  </tr>
                </tfoot>
              </table>
            </div>
            <template v-else>
              <div class="list-group list-group-flush">
                <div v-for="r in rows" :key="r.id" class="list-group-item" :class="{ 'tb-row-ignored': r.is_ignored }">
                  <div class="d-flex gap-2 align-items-baseline"><div class="fw-medium flex-fill lh-sm">{{ r.desc }}</div><div class="tb-num fw-bold">{{ r.qtyText }}</div></div>
                  <div class="small"><span class="font-monospace">{{ r.code }}</span><template v-if="r.order"><span class="text-secondary"> · </span><Link :href="`/orders/${r.order.id}`" class="font-monospace">{{ r.order.number }}</Link></template></div>
                  <div v-if="!r.is_ignored" class="tb-num text-secondary small mt-1">{{ r.priceText }} × {{ r.qtyText }} = <span class="text-body fw-medium">{{ r.amountText }}</span></div>
                  <div v-else class="small d-flex gap-1 align-items-center mt-1"><IconBan :size="14" aria-hidden="true" />{{ r.reason }}</div>
                </div>
              </div>
              <div class="card-footer tb-num d-flex justify-content-between"><span class="fw-bold">{{ t('orders.show.total') }} · {{ fmtQty(inv.totals.quantity) }}</span><span class="fw-bold">{{ fmtMoney(inv.totals.amount, cur) }}</span></div>
            </template>
          </div>

          <div v-if="receiving" class="tb-sticky-foot">
            <div class="tb-num fw-bold fs-3" style="flex: 1 1 220px" aria-live="polite">{{ sumText }}</div>
            <TButton :class="{ 'flex-fill': phone }" @click="stopReceive">{{ t('orders.cancelBtn') }}</TButton>
            <TButton variant="main" :class="{ 'flex-fill': phone }" :icon="IconPackageImport" :disabled="summary.problems > 0" @click="askReceive">{{ t('orders.inv.confirmRecv') }}</TButton>
          </div>
        </div>

        <div class="tb-split-side">
          <div class="card">
            <div class="card-body">
              <div class="datagrid" style="--tblr-datagrid-item-width: 9rem">
                <div class="datagrid-item"><div class="datagrid-title">{{ t('orders.inv.supplier') }}</div><div class="datagrid-content">{{ inv.supplier.name }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">{{ t('orders.inv.currency') }}</div><div class="datagrid-content">{{ inv.currency }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">{{ t('orders.inv.entered') }}</div><div class="datagrid-content tb-num">{{ inv.at }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">{{ t('orders.inv.amount') }}</div><div class="datagrid-content tb-num fw-bold">{{ fmtMoney(inv.totals.amount, cur) }}</div></div>
              </div>
              <div class="datagrid-title mt-3 mb-2">{{ t('orders.inv.ordersOf') }}</div>
              <div class="d-flex flex-column gap-2">
                <div v-for="o in inv.orders" :key="o.id" class="d-flex flex-wrap gap-2 align-items-center">
                  <Link :href="`/orders/${o.id}`" class="font-monospace fw-bold">{{ o.number }}</Link>
                  <span class="font-monospace text-secondary small">{{ o.supplier_order_no }}</span>
                  <span class="ms-auto"><StatusBadge :status="o.status" /></span>
                </div>
              </div>
            </div>
          </div>
          <div class="card">
            <div class="card-header"><h3 class="card-title">{{ t('orders.inv.files') }}</h3></div>
            <div class="list-group list-group-flush">
              <div class="list-group-item d-flex gap-2 align-items-center">
                <IconFileSpreadsheet :size="24" class="text-secondary flex-shrink-0" aria-hidden="true" />
                <div class="flex-fill min-w-0"><div class="font-monospace fw-medium small tb-break">{{ inv.original_name }}</div><div class="text-secondary small tb-num">{{ t('orders.inv.file') }}<template v-if="inv.size"> · {{ fileSize(inv.size) }}</template></div></div>
                <a v-press :href="`/orders/invoices/${inv.id}/file`" class="btn btn-icon btn-quiet" :aria-label="t('orders.download')" :title="t('orders.download')" download><IconDownload :size="18" /></a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <TModal v-model:open="customsOpen" :title="t('orders.inv.customsTitle')" size="sm" :persistent="busy" :close-on-outside="false">
    <div class="d-flex gap-3"><IconBuildingBank :size="28" class="text-cyan flex-shrink-0" aria-hidden="true" /><div>{{ t('orders.inv.customsText', { number: inv.number, orders: orderList }) }}</div></div>
    <div v-if="stepErr" class="alert alert-danger mt-3 mb-0" role="alert">{{ stepErr }}</div>
    <template #footer="{ close }">
      <TButton autofocus :disabled="busy" @click="close">{{ t('orders.cancelBtn') }}</TButton>
      <TButton variant="main" :loading="busy" @click="customs">{{ t('orders.inv.toCustoms') }}</TButton>
    </template>
  </TModal>
  <TModal v-model:open="recvOpen" :title="t('orders.inv.recvConfirmTitle')" layer="modal" :persistent="busy" :close-on-outside="false">
    <div class="d-flex flex-column gap-3">
      <div class="d-flex gap-3">
        <IconPackageImport :size="28" class="text-green flex-shrink-0" aria-hidden="true" />
        <div><div>{{ t('orders.inv.recvConfirmText') }}</div><div class="text-secondary mt-2">{{ t('orders.inv.recvConfirmRest', { orders: orderList }) }}</div></div>
      </div>
      <div class="tb-num fw-bold fs-3 p-2 rounded bg-body-secondary">{{ sumText }}</div>
      <div v-if="stepErr" class="alert alert-danger m-0" role="alert">{{ stepErr }}</div>
    </div>
    <template #footer="{ close }">
      <TButton autofocus :disabled="busy" @click="close">{{ t('orders.cancelBtn') }}</TButton>
      <TButton variant="main" :loading="busy" @click="receive">{{ t('orders.inv.confirmRecv') }}</TButton>
    </template>
  </TModal>
</template>
