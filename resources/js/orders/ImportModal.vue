<script setup lang="ts">
/**
 * O7 — «Մուտքագրել ինվոյս» (B-INVOICE-1…5): a wide centred window of two steps, «Ֆայլ» → «Նախադիտում» (TSteps).
 * The file (xls / xlsx, the DPL's shape) is read by the server at once (`POST /orders/invoices/preview` answers the page
 * back with `flash.preview` — nothing is written): while it reads, the file's row turns its spinner and an unknown-progress
 * bar runs (B-HTML-PROGRESS-1). The preview: the number (prefilled from the file's name, editable — a number already used
 * says so on its field and keeps «Հաստատել» off), the supplier and the currency, four tiles (orders, rows taken, rows
 * ignored, amount), then one block per order the file names — its rows (code, part, in the file, ordered, the difference
 * in orange, price, amount) and «→ Pickup»; the rows that do not fit are shown disabled with their reason and count
 * nowhere (D-AS-12, B-INVOICE-5). A refused file says why above everything (the missing column, no active order of ours,
 * two suppliers) and offers «Այլ ֆայլ». «Հաստատել · N պատվեր → Pickup» sends the same file with the number; the invoice's
 * page opens (B-FORM-7). The window is a form: no outside close; dirty once a file is read (B-GUARD-2).
 */
import { computed, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { IconAlertTriangle, IconArrowLeft, IconArrowRight, IconBan } from '@tabler/icons-vue'
import { TBadge, TButton, TFileDrop, TInput, TModal, TSteps, useMedia, PHONE, useToasts } from '@/ui'
import { fmtQty } from '@/warehouse/logic'
import { diffText, fmtMoney, orderedOf, previewStats } from './logic'
import StatusBadge from './StatusBadge.vue'
import { useOrders } from './useOrders'
import type { Preview, PreviewOrder, PreviewRow } from './types'

const open = defineModel<boolean>('open', { default: false })
const { t, partName } = useOrders()
const toasts = useToasts()
const phone = useMedia(PHONE)

const file = ref<File | null>(null)
const preview = ref<Preview | null>(null)
const reading = ref(false)
const saving = ref(false)
const fileErr = ref('')
const number = ref('')
const numberErr = ref('')
watch(open, (o) => {
  if (!o) return
  file.value = null
  preview.value = null
  fileErr.value = ''
  numberErr.value = ''
})

function read(f: File) {
  preview.value = null
  fileErr.value = ''
  numberErr.value = ''
  reading.value = true
  router.post('/orders/invoices/preview', { file: f }, {
    forceFormData: true,
    preserveScroll: true,
    preserveState: true,
    onSuccess: (pg) => {
      const p = (pg.props.flash as { preview?: Preview } | null)?.preview ?? null
      preview.value = p
      number.value = p?.number ?? ''
    },
    onError: (e) => (fileErr.value = e.file ?? Object.values(e)[0] ?? t('orders.failed')),
    onFinish: () => (reading.value = false),
  })
}
function repick() {
  file.value = null
  preview.value = null
  fileErr.value = ''
}
const step = computed(() => (preview.value ? 1 : 0))
const steps = computed(() => [
  { key: 'file', label: t('orders.imp.s1'), current: step.value === 0 },
  { key: 'preview', label: t('orders.imp.s2'), current: step.value === 1 },
])
const stats = computed(() => (preview.value ? previewStats(preview.value) : null))
const cur = computed(() => preview.value?.currency ?? '')
/** B-INVOICE-1: the number the file already used is refused on its field before the send. */
const taken = computed(() => !!preview.value?.number_taken && number.value.trim().toLowerCase() === preview.value.number.toLowerCase())
const numberError = computed(() => numberErr.value || (taken.value ? t('orders.imp.numberTaken', { supplier: preview.value?.supplier.name ?? '', number: number.value.trim() }) : ''))
watch(number, () => (numberErr.value = ''))

interface GroupView { key: string; title: string; status: PreviewOrder | null; other: PreviewRow['other']; moves: boolean; meta: string; rows: RowView[] }
interface RowView { key: string; code: string; desc: string; reason: string | null; qty: string; ord: string; diff: { text: string; off: boolean } | null; price: string; amount: string; old: boolean }
const groups = computed<GroupView[]>(() => {
  const p = preview.value
  if (!p) return []
  const row = (o: PreviewOrder | null, r: PreviewRow): RowView => {
    const ord = o && !r.is_ignored ? orderedOf(o, r.part?.id) : null
    const line = o && r.part ? o.lines.find((l) => l.part.id === r.part!.id) : undefined
    return {
      key: `${r.row_no}`,
      code: r.code,
      desc: r.description || (r.part ? partName(r.part) : ''),
      reason: r.is_ignored ? r.reason : null,
      qty: fmtQty(r.quantity),
      ord: ord ? fmtQty(ord) : '—',
      diff: line && !r.is_ignored ? diffText(line.in_file, line.ordered) : null,
      price: fmtMoney(r.unit_price, cur.value, false),
      amount: r.is_ignored ? '—' : fmtMoney(r.amount, cur.value, false),
      old: r.old_code,
    }
  }
  const out: GroupView[] = p.orders.map((o) => {
    const taken = o.rows.filter((r) => !r.is_ignored).length
    return {
      key: `o${o.id}`, title: `${o.number} · ${o.supplier_order_no}`, status: o, other: null, moves: o.moves,
      meta: o.moves ? t('orders.imp.groupMeta', { n: taken, amount: fmtMoney(o.amount, cur.value) }) : t('orders.imp.ignoredMeta'),
      rows: o.rows.map((r) => row(o, r)),
    }
  })
  // the rows of an order that is not ours or not active, grouped by the ORDER NO the file gives them (D-AS-12)
  const byNo = new Map<string, PreviewRow[]>()
  for (const r of p.ignored) byNo.set(r.order_no, [...(byNo.get(r.order_no) ?? []), r])
  for (const [no, rows] of byNo) {
    const other = rows[0]?.other ?? null
    out.push({ key: `n${no}`, title: other ? `${other.number} · ${no}` : no, status: null, other, moves: false, meta: t('orders.imp.ignoredMeta'), rows: rows.map((r) => row(null, r)) })
  }
  return out
})

const dirty = computed(() => !!preview.value && !saving.value)
function confirm() {
  if (!file.value || !preview.value || taken.value) return
  if (!number.value.trim()) {
    numberErr.value = t('orders.imp.numberRequired')
    return
  }
  saving.value = true
  const moving = stats.value?.orders ?? 0
  router.post('/orders/invoices', { file: file.value, number: number.value.trim() }, {
    forceFormData: true,
    onSuccess: () => {
      toasts.show('success', t('orders.imp.done', { n: moving }))
      open.value = false
    },
    onError: (e) => {
      if (e.number) numberErr.value = e.number
      else fileErr.value = e.file ?? Object.values(e)[0] ?? t('orders.failed')
    },
    onFinish: () => (saving.value = false),
  })
}
</script>

<template>
  <TModal v-model:open="open" :title="t('orders.imp.title')" size="lg" :dirty="dirty" :close-on-outside="false" :persistent="saving">
    <div class="d-flex flex-column gap-3">
      <TSteps :steps="steps" :label="t('orders.imp.title')" />

      <template v-if="!file">
        <TFileDrop v-model="file" block :text="t('orders.imp.drop')" accept=".xls,.xlsx" @picked="read" />
        <div class="form-hint">{{ t('orders.imp.shape') }} <span class="font-monospace">PART NO · DESCRIPTION · QTY · UNIT PRICE · AMOUNT · ORDER NO · CASE NO</span></div>
      </template>
      <template v-else>
        <TFileDrop v-model="file" :text="t('orders.imp.drop')" :meta="preview ? t('orders.imp.rows', { n: preview.totals.rows + preview.totals.ignored }) : undefined">
          <template #end>
            <span v-if="reading" class="spinner-border spinner-border-sm text-secondary" role="status" :aria-label="t('orders.imp.reading')" />
            <TButton v-else size="sm" :disabled="saving" @click="repick">{{ t('orders.imp.otherFile') }}</TButton>
          </template>
        </TFileDrop>
        <div v-if="reading" role="status">
          <div class="text-secondary mb-2">{{ t('orders.imp.reading') }}</div>
          <div class="progress progress-sm"><div class="progress-bar progress-bar-indeterminate" /></div>
        </div>
        <div v-if="fileErr" class="alert alert-danger m-0" role="alert">
          <div class="d-flex gap-2">
            <IconAlertTriangle :size="20" class="flex-shrink-0" aria-hidden="true" />
            <div class="min-w-0"><div class="fw-bold">{{ t('orders.imp.refused') }}</div><div>{{ fileErr }}</div></div>
          </div>
        </div>
      </template>

      <template v-if="preview && stats">
        <div class="row g-3">
          <div class="col-12 col-sm-6">
            <TInput v-model="number" :label="t('orders.imp.number')" required class="font-monospace" autocomplete="off" :error="numberError" :hint="t('orders.imp.numberHint', { file: preview.file_name })" />
          </div>
          <div class="col-12 col-sm-6">
            <div class="form-label">{{ t('orders.imp.supCur') }}</div>
            <div class="fw-medium py-2">{{ preview.supplier.name }} · {{ preview.currency }}</div>
          </div>
        </div>
        <div class="d-grid gap-2" :style="{ gridTemplateColumns: `repeat(${phone ? 2 : 4}, minmax(0, 1fr))` }">
          <div class="tb-stat"><div class="text-secondary small">{{ t('orders.imp.stOrders') }}</div><div class="tb-stat-n tb-num">{{ stats.orders }}</div></div>
          <div class="tb-stat"><div class="text-secondary small">{{ t('orders.imp.stTaken') }}</div><div class="tb-stat-n tb-num text-green">{{ stats.taken }}</div></div>
          <div class="tb-stat"><div class="text-secondary small">{{ t('orders.imp.stIgnored') }}</div><div class="tb-stat-n tb-num text-secondary">{{ stats.ignored }}</div></div>
          <div class="tb-stat"><div class="text-secondary small">{{ t('orders.imp.stAmount') }}</div><div class="tb-stat-n tb-num">{{ fmtMoney(stats.amount, preview.currency, false) }}</div></div>
        </div>

        <div v-for="g in groups" :key="g.key">
          <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
            <span class="font-monospace fw-bold">{{ g.title }}</span>
            <template v-if="g.status">
              <StatusBadge status="active" />
              <template v-if="g.moves"><IconArrowRight :size="16" class="text-secondary" aria-hidden="true" /><StatusBadge status="pickup" /></template>
            </template>
            <StatusBadge v-else-if="g.other" :status="g.other.status" />
            <TBadge v-else tone="gray">{{ t('orders.imp.notOurs') }}</TBadge>
            <span class="text-secondary small tb-num ms-auto">{{ g.meta }}</span>
          </div>
          <div v-if="!phone" class="table-responsive border rounded">
            <table class="table table-vcenter card-table m-0">
              <thead>
                <tr>
                  <th style="width: 20%">{{ t('orders.imp.colCode') }}</th>
                  <th style="width: 30%">{{ t('orders.show.part') }}</th>
                  <th class="text-end" style="width: 9%">{{ t('orders.imp.colInFile') }}</th>
                  <th class="text-end" style="width: 9%">{{ t('orders.show.ordered') }}</th>
                  <th class="text-end" style="width: 9%">{{ t('orders.imp.colDiff') }}</th>
                  <th class="text-end" style="width: 10%">{{ t('orders.show.unitPrice') }}</th>
                  <th class="text-end" style="width: 13%">{{ t('orders.show.amount') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="r in g.rows" :key="r.key" :class="{ 'tb-row-ignored': r.reason }" :aria-disabled="r.reason ? true : undefined">
                  <td><span class="font-monospace small text-nowrap">{{ r.code }}</span><div v-if="r.old" class="text-secondary small">{{ t('orders.imp.oldCode') }}</div></td>
                  <td>
                    <div class="lh-sm">{{ r.desc }}</div>
                    <div v-if="r.reason" class="small d-flex gap-1 align-items-center"><IconBan :size="14" aria-hidden="true" />{{ r.reason }}</div>
                  </td>
                  <td class="text-end tb-num">{{ r.qty }}</td>
                  <td class="text-end tb-num">{{ r.ord }}</td>
                  <td class="text-end tb-num" :class="r.diff?.off ? 'text-orange fw-bold' : 'text-secondary'">{{ r.diff?.text ?? '—' }}</td>
                  <td class="text-end tb-num text-nowrap">{{ r.price }}</td>
                  <td class="text-end tb-num text-nowrap">{{ r.amount }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="list-group">
            <div v-for="r in g.rows" :key="r.key" class="list-group-item" :class="{ 'tb-row-ignored': r.reason }">
              <div class="d-flex gap-2 align-items-baseline"><div class="fw-medium flex-fill lh-sm">{{ r.desc }}</div><div class="tb-num fw-bold">{{ r.qty }}</div></div>
              <div class="font-monospace small">{{ r.code }}</div>
              <div v-if="!r.reason" class="tb-num text-secondary small mt-1">
                {{ t('orders.show.ordered') }} {{ r.ord }} · <span :class="r.diff?.off ? 'text-orange fw-bold' : ''">{{ r.diff?.text ?? '—' }}</span> · {{ r.amount }}
              </div>
              <div v-else class="small d-flex gap-1 align-items-center mt-1"><IconBan :size="14" aria-hidden="true" />{{ r.reason }}</div>
            </div>
          </div>
        </div>
        <div class="d-flex justify-content-between flex-wrap gap-2 p-2 rounded bg-body-secondary tb-num">
          <span class="fw-bold">{{ t('orders.show.total') }}</span>
          <span class="fw-bold">{{ t('orders.imp.total', { u: fmtQty(stats.quantity), amount: fmtMoney(stats.amount, preview.currency) }) }}</span>
        </div>
      </template>
    </div>
    <template #footer="{ close }">
      <TButton v-if="file && !reading" class="me-auto" :icon="IconArrowLeft" :disabled="saving" @click="repick">{{ t('orders.imp.otherFile') }}</TButton>
      <TButton :disabled="saving" @click="close">{{ t('orders.cancelBtn') }}</TButton>
      <TButton v-if="file" variant="main" :loading="saving" :disabled="!preview || taken || reading" @click="confirm">
        {{ preview && stats ? t('orders.imp.confirm', { n: stats.orders }) : t('ui.confirm') }}
      </TButton>
    </template>
  </TModal>
</template>
