<script setup lang="ts">
/**
 * O10 — the general «Մնացած» (B-REMAIN-4…7): every order's lines its invoice did not fill, one supplier at a time (D-AS-13
 * Q2 (a)) — the supplier's select names each with its count; a picked line proposes its remaining quantity (the stepper,
 * B-STOCK-7), the foot says «Նշված է 2 տող · 3 միավոր», «Ստեղծել նոր պատվեր» makes a draft of that supplier and opens it
 * (B-FORM-7); the picked lines leave the list (the server marks them filled). «Կցել P-…» (bordered) puts them into a draft or
 * waiting order of that supplier picked under the list instead (B-REMAIN-9, AS-023). A refusal stays on its line (G-UX-05).
 * A wide centred window (B-MODAL-1, -2 lg); a form, so it does not close on an outside press and asks the guard once a
 * line is picked (B-GUARD-2).
 */
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { IconCircleCheck } from '@tabler/icons-vue'
import { TButton, TEmptyState, TErrorState, TModal, TSelect, useMedia, PHONE, useToasts } from '@/ui'
import { useSlow } from './useSlow'
import QtyStepper from '@/warehouse/QtyStepper.vue'
import { fmtQty, fromMilli } from '@/warehouse/logic'
import { initialPicks, pickedSummary, remainingSuppliers, type RemainPick } from './logic'
import StatusBadge from './StatusBadge.vue'
import { useOrders } from './useOrders'
import type { RemainingLine } from './types'
import type { AttachOrder } from '@/exit/types'

const props = defineProps<{ lines: RemainingLine[] | null; supplier?: number | null; error?: boolean; orders?: AttachOrder[] | null }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ retry: [] }>()
/** B-STATE-4: the loading line only after `--delay-loading`. */
const slow = useSlow(() => open.value && !props.lines)
const { t, partName, can } = useOrders()
const toasts = useToasts()
const phone = useMedia(PHONE)

const suppliers = computed(() => remainingSuppliers(props.lines ?? []))
const chosen = ref('')
const picks = ref<Record<number, RemainPick>>({})
watch([open, () => props.lines], ([o]) => {
  if (!o) return
  if (!chosen.value || !suppliers.value.some((s) => String(s.id) === chosen.value)) {
    chosen.value = String(props.supplier ?? suppliers.value[0]?.id ?? '')
  }
  picks.value = initialPicks(props.lines ?? [])
}, { immediate: true })
watch(chosen, () => (picks.value = initialPicks(props.lines ?? [])))
const options = computed(() => suppliers.value.map((s) => ({ value: String(s.id), label: t('orders.rem.supplierOpt', { name: s.name, n: s.count }) })))
const list = computed(() => (props.lines ?? []).filter((l) => String(l.supplier?.id ?? '') === chosen.value))
const ordersN = computed(() => new Set(list.value.map((l) => l.order.id)).size)
const sum = computed(() => pickedSummary(list.value, picks.value))
const allOn = computed(() => list.value.length > 0 && list.value.every((l) => picks.value[l.id]?.on))
function toggleAll() {
  const on = !allOn.value
  for (const l of list.value) picks.value[l.id] = { ...(picks.value[l.id] ?? { quantity: l.remaining, on }), on }
}
/** Picking is for the one who may make the new order (B-REMAIN-5); a viewer reads the list. */
const picking = computed(() => can('orders.manage'))
const dirty = computed(() => picking.value && sum.value.lines > 0)

const form = useForm<{ supplier_id: number | null; lines: { line_id: number; quantity: string }[] }>({ supplier_id: null, lines: [] })
/* a line's refusal from whichever send it came from: «Ստեղծել նոր պատվեր» or «Կցել» (G-UX-05) */
const lineErr = (l: RemainingLine) => {
  for (const f of [form, attach]) {
    const i = f.lines.findIndex((x) => x.line_id === l.id)
    if (i < 0) continue
    const e = f.errors as Record<string, string>
    const m = e[`lines.${i}.quantity`] ?? e[`lines.${i}.line_id`]
    if (m) return m
  }
  return undefined
}
const topErr = computed(() => (form.errors as Record<string, string>).lines ?? (form.errors as Record<string, string>).supplier_id)
/* B-REMAIN-9 (AS-023): «Կցել պատվերին» — the picked lines into a draft or waiting order of the chosen supplier; its page next */
const attachable = computed(() => (props.orders ?? []).filter((o) => String(o.supplier?.id ?? '') === chosen.value))
const attachTo = ref('')
watch(attachable, (list) => {
  if (!list.some((o) => String(o.id) === attachTo.value)) attachTo.value = list[0] ? String(list[0].id) : ''
}, { immediate: true })
const attachOptions = computed(() => attachable.value.map((o) => ({ value: String(o.id), label: `${o.number} · ${t(`orders.status.${o.status}`)} · ${t('ex.ms.linesN', { n: o.lines })}` })))
const attachNo = computed(() => attachable.value.find((o) => String(o.id) === attachTo.value)?.number ?? '')
const attach = useForm<{ supplier_id: number | null; order_id: number | null; lines: { line_id: number; quantity: string }[] }>({ supplier_id: null, order_id: null, lines: [] })
const busy = computed(() => form.processing || attach.processing)
function attachLines() {
  if (!sum.value.payload.length || sum.value.invalid || !attachTo.value) return
  attach.supplier_id = Number(chosen.value)
  attach.order_id = Number(attachTo.value)
  attach.lines = sum.value.payload
  const number = attachNo.value
  attach.post('/orders/remaining/attach', {
    onSuccess: () => {
      toasts.show('success', t('ex.rem.done', { number }))
      open.value = false
    },
  })
}
const attachErr = computed(() => {
  const e = attach.errors as Record<string, string>
  return e.order_id ?? e.supplier_id ?? e.lines
})
function create() {
  if (!sum.value.payload.length || sum.value.invalid) return
  form.supplier_id = Number(chosen.value)
  form.lines = sum.value.payload
  form.post('/orders/remaining/new', {
    onSuccess: (pg) => {
      const number = (pg.props as { order?: { number?: string } }).order?.number ?? ''
      toasts.show('success', t('orders.rem.created', { number }))
      open.value = false
    },
  })
}
</script>

<template>
  <TModal v-model:open="open" :title="t('orders.rem.allTitle')" size="xl" :dirty="dirty" :close-on-outside="false" :persistent="busy">
    <div class="d-flex flex-column gap-3">
      <TErrorState v-if="error" @retry="emit('retry')" />
      <div v-else-if="!lines" class="text-secondary" role="status"><template v-if="slow"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true" />{{ t('orders.rem.loading') }}</template></div>
      <template v-else>
        <div v-if="suppliers.length" class="d-flex flex-wrap gap-3 align-items-end">
          <div style="flex: 0 1 320px; min-width: 0" :class="{ 'w-100': phone }">
            <TSelect v-model="chosen" :options="options" :label="t('orders.form.supplier')" />
          </div>
          <div class="text-secondary pb-3" style="flex: 1 1 200px">{{ t('orders.rem.allLead', { n: list.length, o: ordersN }) }}</div>
        </div>
        <TEmptyState v-if="!list.length" :icon="IconCircleCheck" :title="t('orders.rem.empty')" :text="t('orders.rem.emptyHint')" />
        <div v-else-if="!phone" class="table-responsive border rounded">
          <table class="table table-vcenter card-table m-0">
            <thead>
              <tr>
                <th v-if="picking" class="w-1"><label class="tb-check-hit"><input type="checkbox" class="form-check-input m-0" :checked="allOn" :aria-label="t('orders.rem.pickAll')" @change="toggleAll" /></label></th>
                <th class="text-nowrap">{{ t('orders.show.part') }} · {{ t('orders.imp.colCode') }}</th>
                <th class="text-nowrap">{{ t('orders.list.colOrder') }}</th>
                <th class="text-end text-nowrap">{{ t('orders.show.ordered') }}</th>
                <th class="text-end text-nowrap">{{ t('orders.rem.colInInv') }}</th>
                <th class="text-end text-nowrap">{{ t('orders.show.remaining') }}</th>
                <th v-if="picking" class="w-1 text-nowrap">{{ t('orders.rem.colNew') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="l in list" :key="l.id" :class="{ 'tb-row-picked': picks[l.id]?.on }">
                <td v-if="picking"><label class="tb-check-hit"><input v-model="picks[l.id]!.on" type="checkbox" class="form-check-input m-0" style="width: 20px; height: 20px" :aria-label="`${t('orders.rem.pick')}: ${partName(l.part)}`" /></label></td>
                <td><div class="fw-medium lh-sm tb-cell-text">{{ partName(l.part) }}</div><div class="font-monospace small text-nowrap">{{ l.part.oem_code }}</div></td>
                <td class="text-nowrap"><span class="font-monospace">{{ l.order.number }}</span><div><StatusBadge :status="l.order.status" /></div></td>
                <td class="text-end tb-num">{{ fmtQty(l.ordered) }}</td>
                <td class="text-end tb-num text-green fw-bold">{{ fmtQty(l.confirmed) }}</td>
                <td class="text-end tb-num fw-bold">{{ fmtQty(l.remaining) }}</td>
                <td v-if="picking">
                  <QtyStepper v-model="picks[l.id]!.quantity" :unit="l.part.unit" :label="t('orders.rem.colNew')" hide-label :disabled="!picks[l.id]?.on" :error="lineErr(l)" />
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="list-group">
          <div v-for="l in list" :key="l.id" class="list-group-item" :class="{ 'tb-row-picked': picks[l.id]?.on }">
            <label class="d-flex gap-3 align-items-start" style="min-height: 44px">
              <input v-if="picking" v-model="picks[l.id]!.on" type="checkbox" class="form-check-input flex-shrink-0 mt-1" style="width: 22px; height: 22px" />
              <span class="flex-fill min-w-0 d-block">
                <span class="fw-medium d-block lh-sm">{{ partName(l.part) }}</span>
                <span class="font-monospace small d-block">{{ l.part.oem_code }} · {{ l.order.number }}</span>
                <span class="tb-num small d-block mt-1">
                  <span class="text-secondary">{{ t('orders.show.ordered') }} {{ fmtQty(l.ordered) }} · </span>
                  <span class="text-green fw-bold">{{ t('orders.rem.colInInv') }} {{ fmtQty(l.confirmed) }}</span>
                  <span class="text-secondary"> · </span><span class="fw-bold">{{ t('orders.show.remaining') }} {{ fmtQty(l.remaining) }}</span>
                </span>
              </span>
            </label>
            <div v-if="picking" class="mt-2">
              <QtyStepper v-model="picks[l.id]!.quantity" :unit="l.part.unit" :label="t('orders.rem.colNew')" hide-label :disabled="!picks[l.id]?.on" :error="lineErr(l)" />
            </div>
          </div>
        </div>
        <div v-if="topErr" class="text-danger small" role="alert">{{ topErr }}</div>
        <div v-if="list.length && picking" class="d-flex flex-wrap gap-3 align-items-end">
          <TSelect v-if="attachable.length" v-model="attachTo" :options="attachOptions" :label="t('ex.rem.pickOrder')" :error="attachErr" class="mb-0 tb-ex-place" />
          <div v-else class="text-secondary small">{{ t('ex.rem.none') }}</div>
        </div>
      </template>
    </div>
    <template #footer="{ close }">
      <div v-if="list.length && picking" class="text-secondary tb-num me-auto">{{ t('orders.rem.foot', { n: sum.lines, u: fmtQty(fromMilli(sum.units)) }) }}</div>
      <TButton :disabled="busy" @click="close">{{ t('orders.close') }}</TButton>
      <TButton v-if="list.length && can('orders.manage') && attachable.length" :loading="attach.processing" :disabled="busy || !sum.payload.length || sum.invalid > 0 || !attachTo" @click="attachLines">{{ t('ex.rem.attachTo', { number: attachNo }) }}</TButton>
      <TButton v-if="list.length && can('orders.manage')" variant="main" :loading="form.processing" :disabled="busy || !sum.payload.length || sum.invalid > 0" @click="create">{{ t('orders.rem.create') }}</TButton>
    </template>
  </TModal>
</template>
