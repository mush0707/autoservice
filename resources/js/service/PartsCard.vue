<script setup lang="ts">
/**
 * S4 — a work order's parts, each a request to the warehouse (B-WORK-21, the approved design D-AS-41, B-WORK-7, -8, -11): while the
 * order is open, «Պահանջել պահեստամաս» searches the warehouse (`/warehouse/lookup/parts` — the orders' search: a name, a
 * code, an old code, a model; an empty field offers «Վերջինները» — B-AUTO-2) with the parts that fit the car first, each
 * with its code (or «Կոդ չկա», greyed: a part without its code is never requested — B-AUTO-12), its models, what is free
 * and its price; one already waiting in this order is greyed «արդեն հարցված է». A pick asks for 1 at the part's price.
 * A waiting line: the one-row stepper (B-STOCK-26) and a bordered remove; every line while open: its price in place. The
 * columns: asked, issued, missing (orange), the state (its badge; «Պատվիրված · P-…» links the order), price, amount (only
 * the issued counts). «Պատվիրել պակասը» with its count opens S6 (AS-023, `orders.manage`). A person
 * without the warehouse's key sees why the search is not there (AS-020 decision 10). Desktop a table; tablet and phone
 * record rows (B-TABLE-7).
 */
import { computed, onBeforeUnmount, ref } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { IconPackage, IconTrash, IconTruckDelivery } from '@tabler/icons-vue'
import { TAutocomplete, TBadge, TButton, TEmptyState, TIconButton, useFlash, useMedia, PHONE, TABLET, SEARCH_DEBOUNCE, type AcItem, type AcSource } from '@/ui'
import QtyStepper from '@/warehouse/QtyStepper.vue'
import { fmtQty, toMilli } from '@/warehouse/logic'
import { LINE_TONE, carTitle, lineState, missingLines } from '@/clients/logic'
import { useCs } from '@/clients/useCs'
import PriceInput from './PriceInput.vue'
import type { WoPart, WorkOrderView } from '@/clients/types'

const props = defineProps<{ order: WorkOrderView; editable: boolean }>()
const emit = defineEmits<{ orderMissing: [] }>()
const { t, name, qty, dram, can } = useCs()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)
const flasher = useFlash()

/* ── the search (the orders' search, the car's parts first) ── */
interface Found { id: number; name_hy: string; name_en: string | null; oem_code: string | null; unit: string; free: string; sale_price: number | null; old_code: string | null; models?: string[] }
const model = computed(() => carTitle(props.order.car))
const waitingIds = computed(() => new Set(props.order.parts.filter((p) => p.status === 'requested').map((p) => p.part.id)))
const source: AcSource = async (q, signal) => {
  const r = await fetch(`/warehouse/lookup/parts?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal })
  const d = (await r.json()) as { data: Found[] }
  const fits = (p: Found) => (p.models ?? []).some((m) => m === model.value)
  const items = d.data.map((p) => {
    const why = !p.oem_code ? t('cs.service.noCode') : waitingIds.value.has(p.id) ? t('cs.service.askedAlready') : undefined
    return { value: String(p.id), label: name(p), disabled: why, data: p } satisfies AcItem
  })
  // the latest keep their order (B-AUTO-2); a search puts the car's parts first, then the ones that can be picked
  if (!q) return items
  const rank = (i: AcItem) => (i.disabled ? 2 : fits(i.data as Found) ? 0 : 1)
  return [...items].sort((a, b) => rank(a) - rank(b))
}
const found = (it: AcItem) => it.data as Found
const add = useForm<{ part_id: number; quantity: string; price: number | null }>({ part_id: 0, quantity: '1', price: null })
const addErr = computed(() => {
  const e = add.errors as Record<string, string>
  return e.part_id ?? e.quantity ?? e.price ?? e.status
})
const picked = computed<AcItem | null>({
  get: () => null,
  set: (it) => {
    if (!it || it.disabled || add.processing) return
    const p = found(it)
    add.part_id = p.id
    add.quantity = '1'
    add.price = p.sale_price
    add.post(`/service/${props.order.id}/parts`, {
      async: true,
      preserveScroll: true,
      preserveState: true,
      onSuccess: (pg) => {
        const id = (pg.props.flash as { id?: number } | null)?.id
        if (id) flasher.flash([id])
      },
    })
  },
})

/* ── a line: its quantity (a waiting one — B-WORK-8), its price, its removal ── */
const lineErr = ref<Record<string, string>>({})
const qtyDraft = ref<Record<number, string>>({})
const timers = new Map<number, ReturnType<typeof setTimeout>>()
function send(p: WoPart, data: Record<string, string | number>, field: 'quantity' | 'price') {
  // async: a line's write never cancels another one in flight (Inertia's sync visits interrupt each other — B-BASE-12)
  router.put(`/service/${props.order.id}/parts/${p.id}`, data, {
    async: true,
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      const next = { ...lineErr.value }
      delete next[`${p.id}.${field}`]
      lineErr.value = next
      if (field === 'quantity') {
        const d = { ...qtyDraft.value }
        delete d[p.id]
        qtyDraft.value = d
      }
      flasher.flash([p.id])
    },
    onError: (e) => (lineErr.value = { ...lineErr.value, [`${p.id}.${field}`]: e[field] ?? Object.values(e)[0] ?? t('cs.service.failed') }),
  })
}
/** The stepper's presses send their last value once, after the search's wait (B-BASE-12: never one request per press);
 *  an empty or zero quantity is said under the stepper and not sent; a value still waiting is sent when the page goes. */
const pending = new Map<number, () => void>()
function setQty(p: WoPart, v: string) {
  qtyDraft.value = { ...qtyDraft.value, [p.id]: v }
  const old = timers.get(p.id)
  if (old) clearTimeout(old)
  timers.delete(p.id)
  pending.delete(p.id)
  const m = toMilli(v)
  if (m === null || m <= 0) {
    lineErr.value = { ...lineErr.value, [`${p.id}.quantity`]: t('cs.service.qtyErr') }
    return
  }
  const go = () => {
    pending.delete(p.id)
    timers.delete(p.id)
    send(p, { quantity: v }, 'quantity')
  }
  pending.set(p.id, go)
  timers.set(p.id, setTimeout(go, SEARCH_DEBOUNCE))
}
onBeforeUnmount(() => {
  timers.forEach(clearTimeout)
  pending.forEach((go) => go())
})
const removing = ref<number | null>(null)
function remove(p: WoPart) {
  if (removing.value) return
  removing.value = p.id
  router.delete(`/service/${props.order.id}/parts/${p.id}`, { async: true, preserveScroll: true, preserveState: true, onFinish: () => (removing.value = null) })
}

const lines = computed(() =>
  props.order.parts.map((p) => {
    const st = lineState(p, props.order.status)
    const missing = toMilli(p.missing) ?? 0
    const issued = toMilli(p.issued) ?? 0
    return {
      ...p,
      st,
      name: name(p.part),
      waiting: st === 'waiting',
      step: props.editable && st === 'waiting',
      qtyValue: qtyDraft.value[p.id] ?? p.quantity,
      askedText: qty(p.quantity, p.part.unit),
      issuedText: p.status === 'answered' ? fmtQty(p.issued) : '—',
      missingText: missing > 0 ? fmtQty(p.missing) : '—',
      missingCls: missing > 0 ? 'text-orange fw-bold' : 'text-secondary',
      stText: st === 'part' ? t('cs.service.line.part', { n: qty(p.missing, p.part.unit) }) : t(`cs.service.line.${st}`),
      amountText: issued > 0 && st !== 'back' ? dram(p.amount) : '—',
      muted: st === 'dropped' || st === 'back',
    }
  }),
)
const missN = computed(() => missingLines(props.order.parts, props.order.status).length)
const whCan = computed(() => can('warehouse.view'))
</script>

<template>
  <div class="card">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center">
      <h3 class="card-title">{{ t('cs.service.parts') }}</h3>
      <span class="badge bg-secondary-lt tb-num">{{ order.parts.length }}</span>
      <div v-if="missN && can('orders.manage')" class="ms-auto">
        <!-- S6 (AS-023, B-WORK-24): it makes or changes an order — `orders.manage` -->
        <TButton variant="attention" :icon="IconTruckDelivery" @click="emit('orderMissing')">
          {{ t('cs.service.orderMissing') }}<span class="badge bg-orange text-orange-fg tb-count-badge tb-num">{{ missN }}</span>
        </TButton>
      </div>
    </div>
    <div v-if="editable" class="card-body border-bottom">
      <TAutocomplete v-if="whCan" v-model="picked" :source="source" :label="t('cs.service.askPart')" :placeholder="t('cs.service.partSearch')" :error="addErr" :empty-heading="t('ui.latest')">
        <template #item="{ item }">
          <span class="d-flex gap-3 align-items-start w-100 text-wrap">
            <IconPackage :size="20" class="text-secondary mt-1 flex-shrink-0" aria-hidden="true" />
            <span class="flex-fill min-w-0 d-block">
              <span class="fw-medium d-block tb-ac-label">{{ item.label }}</span>
              <span class="d-block small">
                <span v-if="found(item).oem_code" class="font-monospace">{{ found(item).oem_code }}</span>
                <TBadge v-else tone="gray">{{ t('cs.service.noCode') }}</TBadge>
                <span v-if="found(item).old_code && found(item).oem_code" class="text-secondary"> · {{ t('cs.service.oldCode', { old: found(item).old_code }) }}</span>
              </span>
              <span v-if="found(item).models?.length" class="d-flex flex-wrap gap-1 mt-1">
                <span v-for="m in found(item).models" :key="m" class="badge bg-blue-lt">{{ m }}</span>
              </span>
            </span>
            <span class="text-end flex-shrink-0 d-block tb-ac-side">
              <span class="d-block tb-num fw-medium" :class="{ 'text-red': (toMilli(found(item).free) ?? 0) === 0 }">{{ t('cs.service.free', { q: qty(found(item).free, found(item).unit) }) }}</span>
              <span v-if="found(item).sale_price" class="d-block tb-num text-secondary small">{{ dram(found(item).sale_price) }}</span>
              <span v-if="item.disabled" class="d-block text-secondary small">{{ item.disabled }}</span>
            </span>
          </span>
        </template>
      </TAutocomplete>
      <div v-else class="text-secondary small">{{ t('cs.service.noWh') }}</div>
    </div>

    <TEmptyState v-if="!order.parts.length" :title="t('cs.service.noParts')" :text="editable && whCan ? t('cs.service.noPartsText') : undefined" />
    <div v-else-if="desktop" class="table-responsive">
      <table class="table table-vcenter card-table m-0 tb-wo-parts">
        <thead>
          <tr>
            <th>{{ t('cs.service.part') }}</th>
            <th>{{ t('cs.service.colAsked') }}</th>
            <th class="text-end">{{ t('cs.service.colGiven') }}</th>
            <th class="text-end">{{ t('cs.service.colMissing') }}</th>
            <th>{{ t('cs.service.colState') }}</th>
            <th class="text-end">{{ t('cs.service.price') }}</th>
            <th class="text-end">{{ t('cs.service.colAmount') }}</th>
            <th v-if="editable" class="w-1"><span class="visually-hidden">{{ t('ui.actions') }}</span></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="l in lines" :key="l.id" :class="[flasher.cls(l.id), { 'tb-row-archived': l.muted }]">
            <td><div class="fw-medium lh-sm tb-cell-text">{{ l.name }}</div><div class="small font-monospace">{{ l.part.oem_code ?? t('cs.service.noCode') }}</div></td>
            <td class="w-1">
              <QtyStepper v-if="l.step" :model-value="l.qtyValue" :unit="l.part.unit" :label="t('cs.service.colAsked')" hide-label :error="lineErr[`${l.id}.quantity`]" @update:model-value="setQty(l, $event)" />
              <span v-else class="tb-num text-nowrap">{{ l.askedText }}</span>
            </td>
            <td class="text-end tb-num">{{ l.issuedText }}</td>
            <td class="text-end tb-num" :class="l.missingCls">{{ l.missingText }}</td>
            <td>
              <div class="d-flex flex-wrap gap-1 align-items-center">
                <TBadge :tone="LINE_TONE[l.st]">{{ l.stText }}</TBadge>
                <Link v-if="l.order && can('orders.view')" :href="`/orders/${l.order.id}`" class="font-monospace fw-medium small">{{ l.order.number }}</Link>
                <span v-else-if="l.order" class="font-monospace small">{{ l.order.number }}</span>
              </div>
            </td>
            <td class="text-end">
              <PriceInput v-if="editable" :value="l.price" small :label="t('cs.service.price')" :error="lineErr[`${l.id}.price`]" @commit="send(l, { price: $event }, 'price')" />
              <span v-else class="tb-num text-nowrap">{{ dram(l.price) }}</span>
            </td>
            <td class="text-end tb-num fw-medium text-nowrap" :class="{ 'text-secondary': l.amountText === '—' }">{{ l.amountText }}</td>
            <td v-if="editable" class="text-end">
              <TIconButton v-if="l.waiting" size="sm" :icon="IconTrash" :label="t('cs.service.removeLine')" :disabled="removing === l.id" @click="remove(l)" />
            </td>
          </tr>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="6" scope="row" class="text-start">{{ t('cs.service.parts') }} <span class="text-secondary fw-normal">· {{ t('cs.service.onlyGiven') }}</span></th>
            <td class="text-end tb-num fw-bold text-nowrap">{{ dram(order.totals.parts) }}</td>
            <td v-if="editable" />
          </tr>
        </tfoot>
      </table>
    </div>
    <div v-else class="list-group list-group-flush">
      <div v-for="l in lines" :key="l.id" class="list-group-item" :class="[flasher.cls(l.id), { 'tb-row-archived': l.muted }]">
        <div class="d-flex gap-2 align-items-start">
          <div class="flex-fill min-w-0"><div class="fw-medium lh-sm">{{ l.name }}</div><div class="small font-monospace">{{ l.part.oem_code ?? t('cs.service.noCode') }}</div></div>
          <TIconButton v-if="editable && l.waiting" :icon="IconTrash" :label="t('cs.service.removeLine')" :disabled="removing === l.id" @click="remove(l)" />
        </div>
        <div class="mt-2 d-flex flex-wrap gap-1 align-items-center">
          <TBadge :tone="LINE_TONE[l.st]">{{ l.stText }}</TBadge>
          <Link v-if="l.order && can('orders.view')" :href="`/orders/${l.order.id}`" class="font-monospace fw-medium small">{{ l.order.number }}</Link>
          <span v-else-if="l.order" class="font-monospace small">{{ l.order.number }}</span>
        </div>
        <div v-if="l.step" class="mt-2">
          <QtyStepper :model-value="l.qtyValue" :unit="l.part.unit" :label="t('cs.service.colAsked')" hide-label :error="lineErr[`${l.id}.quantity`]" @update:model-value="setQty(l, $event)" />
        </div>
        <div class="tb-num mt-2 tb-three">
          <div><div class="text-secondary small">{{ t('cs.service.colAsked') }}</div><div class="fw-medium">{{ l.askedText }}</div></div>
          <div><div class="text-secondary small">{{ t('cs.service.colGiven') }}</div><div class="fw-medium">{{ l.issuedText }}</div></div>
          <div><div class="text-secondary small">{{ t('cs.service.colMissing') }}</div><div class="fw-medium" :class="l.missingCls">{{ l.missingText }}</div></div>
        </div>
        <div class="d-flex gap-2 align-items-center mt-2">
          <div class="flex-fill">
            <PriceInput v-if="editable" :value="l.price" :label="t('cs.service.price')" :error="lineErr[`${l.id}.price`]" class="tb-price-left" @commit="send(l, { price: $event }, 'price')" />
            <span v-else class="tb-num text-secondary small">{{ dram(l.price) }}</span>
          </div>
          <span class="tb-num fw-medium text-nowrap">= {{ l.amountText }}</span>
        </div>
      </div>
      <div class="list-group-item d-flex gap-2 align-items-center">
        <span class="flex-fill fw-bold">{{ t('cs.service.parts') }} <span class="text-secondary fw-normal">· {{ t('cs.service.onlyGiven') }}</span></span>
        <span class="tb-num fw-bold text-nowrap">{{ dram(order.totals.parts) }}</span>
      </div>
    </div>
  </div>
</template>
