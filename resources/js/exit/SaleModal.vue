<script setup lang="ts">
/**
 * W3 — a direct sale (B-EXIT-19, B-SALE-2, the approved design D-AS-41): the client is required (D-AS-30) — searched by name or
 * phone (`TAutocomplete` over the page's `clientOptions`, B-WORK-15), «+ Նոր հաճախորդ «…»» last (the page closes this window,
 * opens C2 and brings it back with the client picked — B-MODAL-10); a picked client shows with «Փոխել». «Ավելացնել
 * պահեստամաս» is the warehouse's part search (a part with nothing free greyed — B-AUTO-12); each line: its place (a select of
 * the places with their free quantity, the fullest first), the stepper, the price (the sale price prefilled, digits only —
 * B-FIELD-8), the amount, a bordered remove (a table on a desktop, record rows below). «Վաճառել» checks in the page (no client, a place's free quantity, no price) and
 * then replaces the body with the confirm (B-MODAL-11): the number comes from the server, the lines, the total, «Պահեստամասերը
 * հենց հիմա դուրս են գալիս»; «Հետ» goes back, the main «Վաճառել · 46 000 ֏» sends once (B-BASE-12). xl on a desktop (its
 * table — B-MODAL-2), record rows on a phone; a form: no outside close, the guard once something is in it.
 */
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { IconBuilding, IconReceipt, IconTrash, IconUser } from '@tabler/icons-vue'
import { TAutocomplete, TButton, TIconButton, TModal, TSelect, useMedia, useToasts, vDigits, PHONE, TABLET, type AcItem, type AcSource } from '@/ui'
import QtyStepper from '@/warehouse/QtyStepper.vue'
import { fmtQty, toMilli, countsWhole } from '@/warehouse/logic'
import { useCs } from '@/clients/useCs'
import type { ClientOption, ClientRef } from '@/clients/types'
import { dramsOf, lineAmount } from './logic'
import { reloadProp } from './reload'
import type { ExPart, PartPlaces } from './types'

const props = defineProps<{ preset?: Pick<ClientRef, 'id' | 'name' | 'kind' | 'phone'> | null; resume?: boolean }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ newClient: [name: string]; sold: [id: number, number: string] }>()
const { t, name, qty, dram, can, unit } = useCs()
const page = usePage()
const toasts = useToasts()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
/* the lines' table needs a desktop's room; a tablet and a phone draw record rows (B-TABLE-7) */
const desktop = computed(() => !phone.value && !tablet.value)

interface Line { key: number; part: ExPart & { sale_price: number | null }; places: PartPlaces['places']; stock: string; quantity: string; price: string }
type Client = Pick<ClientRef, 'id' | 'name' | 'kind' | 'phone'>
const client = ref<Client | null>(null)
const lines = ref<Line[]>([])
const step = ref<'form' | 'confirm'>('form')
const tried = ref(false)
const errors = ref<Record<string, string>>({})
const sending = ref(false)
const adding = ref(false)
let seq = 0

watch(open, (o) => {
  if (!o) return
  if (!props.resume) {
    client.value = null
    lines.value = []
    tried.value = false
  }
  if (props.preset) client.value = { ...props.preset }
  step.value = 'form'
  errors.value = {}
})

/* ── the client (B-WORK-15: the page's `clientOptions` on a partial reload) ── */
const clientSource: AcSource = async (q) => {
  if (!q.trim()) return []
  const list = (await reloadProp<ClientOption[]>('clientOptions', { client_q: q.trim() })) ?? []
  return list.map((c) => ({ value: String(c.id), label: c.name, hint: c.phone ?? undefined, data: c }) satisfies AcItem)
}
const clientPick = computed<AcItem | null>({
  get: () => null,
  set: (it) => {
    if (!it) return
    const c = it.data as ClientOption
    client.value = { id: c.id, name: c.name, kind: c.kind, phone: c.phone }
    delete errors.value.client_id
  },
})

/* ── the parts (the warehouse's search; a part with nothing free is greyed — B-AUTO-12) ── */
interface Found { id: number; name_hy: string; name_en: string | null; oem_code: string | null; unit: string; free: string; sale_price: number | null }
const canSearch = computed(() => can('warehouse.view'))
const partSource: AcSource = async (q, signal) => {
  const r = await fetch(`/warehouse/lookup/parts?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal })
  const d = (await r.json()) as { data: Found[] }
  return d.data.map((p) => ({ value: String(p.id), label: name(p), hint: p.oem_code ?? t('ex.noCode'), disabled: (toMilli(p.free) ?? 0) <= 0 ? t('ex.sl.noFree') : undefined, data: p }) satisfies AcItem)
}
const partPick = computed<AcItem | null>({
  get: () => null,
  set: (it) => {
    if (!it || it.disabled) return
    void addPart((it.data as Found).id)
  },
})
async function addPart(id: number) {
  adding.value = true
  const got = await reloadProp<PartPlaces>('partPlaces', { part: id })
  adding.value = false
  if (!got) return
  const used = new Set(lines.value.map((l) => l.stock))
  const free = got.places.filter((p) => (toMilli(p.free) ?? 0) > 0 && !used.has(String(p.id))).sort((a, b) => (toMilli(b.free) ?? 0) - (toMilli(a.free) ?? 0))
  if (!free.length) return
  lines.value.push({ key: ++seq, part: got.part, places: got.places, stock: String(free[0]!.id), quantity: '1', price: got.part.sale_price ? String(got.part.sale_price) : '' })
  delete errors.value.lines
}
const placeName = (p: PartPlaces['places'][number]) => p.cell?.full_code ?? p.description?.text ?? t('ex.acc.unplaced')
const placeOptions = (l: Line) =>
  l.places
    .filter((p) => (toMilli(p.free) ?? 0) > 0 || String(p.id) === l.stock)
    .map((p) => ({ value: String(p.id), label: t('ex.sl.placeOpt', { place: placeName(p), free: qty(p.free, l.part.unit) }) }))
const placeOf = (l: Line) => l.places.find((p) => String(p.id) === l.stock)
const priceOf = (l: Line) => dramsOf(l.price) ?? l.part.sale_price ?? 0
const amountOf = (l: Line) => lineAmount(l.quantity, priceOf(l))
const total = computed(() => lines.value.reduce((a, l) => a + amountOf(l), 0))

function lineErr(l: Line, i: number, field: 'quantity' | 'price' | 'stock') {
  const srv = errors.value[`lines.${i}.${field === 'stock' ? 'stock_id' : field}`]
  if (srv) return srv
  if (!tried.value) return undefined
  if (field === 'quantity') {
    const p = placeOf(l)
    const m = toMilli(l.quantity) ?? 0
    if (p && m > (toMilli(p.free) ?? 0)) return t('ex.sl.over', { place: placeName(p), free: qty(p.free, l.part.unit), max: fmtQty(p.free) })
    if (m <= 0 || (countsWhole(l.part.unit) && m % 1000 !== 0)) return t('ex.ms.qtyErr', { unit: unit(l.part.unit) })
  }
  if (field === 'price' && l.price === '' && !(l.part.sale_price && l.part.sale_price > 0)) return t('ex.sl.priceReq')
  return undefined
}
const clientErr = computed(() => errors.value.client_id ?? (tried.value && !client.value ? t('ex.sl.clientReq') : undefined))
const linesErr = computed(() => errors.value.lines ?? (tried.value && !lines.value.length ? t('ex.sl.linesReq') : undefined))
const bad = () => !client.value || !lines.value.length || lines.value.some((l, i) => lineErr(l, i, 'quantity') || lineErr(l, i, 'price'))
function check() {
  tried.value = true
  errors.value = {}
  if (!bad()) step.value = 'confirm'
}
const dirty = computed(() => !!client.value || lines.value.length > 0)

function sell() {
  if (sending.value || !client.value) return
  sending.value = true
  const data = { client_id: client.value.id, lines: lines.value.map((l) => ({ stock_id: Number(l.stock), quantity: l.quantity, price: l.price === '' ? null : dramsOf(l.price) })) }
  router.post('/warehouse/exit/sales', data, {
    preserveScroll: true,
    onSuccess: () => {
      const f = (page.props.flash ?? {}) as { id?: number; number?: string }
      open.value = false
      lines.value = []
      client.value = null
      if (f.id) emit('sold', f.id, f.number ?? '')
    },
    onError: (e) => {
      errors.value = e as Record<string, string>
      step.value = 'form'
      toasts.show('danger', t('ex.failed'))
    },
    onFinish: () => (sending.value = false),
  })
}
const confirmText = computed(() =>
  t('ex.sl.confirmText', { client: client.value?.name ?? '', lines: lines.value.map((l) => `${name(l.part)} · ${qty(l.quantity, l.part.unit)}`).join(', ') }),
)
const title = computed(() => (step.value === 'form' ? t('ex.sl.title') : t('ex.sl.confirmTitle')))
</script>

<template>
  <TModal v-model:open="open" :title="title" :size="step === 'form' ? 'xl' : 'sm'" :dirty="dirty && !sending" :close-on-outside="false" :persistent="sending">
    <div v-if="step === 'form'" class="d-flex flex-column gap-3">
      <div>
        <div v-if="client" class="d-flex gap-3 align-items-center tb-ex-picked">
          <component :is="client.kind === 'company' ? IconBuilding : IconUser" :size="22" class="text-secondary flex-shrink-0" aria-hidden="true" />
          <div class="flex-fill min-w-0">
            <div class="form-label mb-0 text-secondary small">{{ t('ex.sl.client') }}</div>
            <div class="fw-medium">{{ client.name }}</div>
            <div v-if="client.phone" class="tb-num text-secondary small">{{ client.phone }}</div>
          </div>
          <TButton size="sm" @click="client = null">{{ t('ex.sl.change') }}</TButton>
        </div>
        <TAutocomplete
          v-else
          v-model="clientPick"
          :source="clientSource"
          :label="t('ex.sl.client')"
          required
          :placeholder="t('ex.sl.clientPh')"
          :error="clientErr"
          :min-chars="1"
          :can-create="can('clients.manage')"
          :create-label="(q: string) => t('ex.sl.newClient', { q })"
          class="mb-0"
          @create="(q: string) => emit('newClient', q)"
        />
      </div>
      <TAutocomplete v-if="canSearch" v-model="partPick" :source="partSource" :label="t('ex.sl.addPart')" :placeholder="t('ex.sl.partPh')" :error="linesErr" :hint="adding ? t('ex.sl.loading') : undefined" class="mb-0" />
      <div v-else class="text-secondary small">{{ t('ex.noLookup') }}</div>

      <template v-if="lines.length">
        <div v-if="desktop" class="table-responsive tb-ex-box">
          <table class="table table-vcenter card-table mb-0">
            <thead>
              <tr>
                <th>{{ t('ex.colPart') }}</th>
                <th>{{ t('ex.colPlace') }}</th>
                <th>{{ t('ex.colQty') }}</th>
                <th class="text-end">{{ t('ex.colPrice') }}</th>
                <th class="text-end">{{ t('ex.colAmount') }}</th>
                <th><span class="visually-hidden">{{ t('ui.actions') }}</span></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(l, i) in lines" :key="l.key">
                <td class="tb-cell-text"><div class="fw-medium lh-sm">{{ name(l.part) }}</div><div class="font-monospace small">{{ l.part.oem_code ?? t('ex.noCode') }}</div></td>
                <td><TSelect v-model="l.stock" :options="placeOptions(l)" :aria-label="t('ex.colPlace')" :error="lineErr(l, i, 'stock')" class="mb-0 tb-ex-place-select" /></td>
                <td><QtyStepper v-model="l.quantity" class="mb-0 tb-ex-stepper" :unit="l.part.unit" hide-label :label="t('ex.colQty')" :error="lineErr(l, i, 'quantity')" /></td>
                <td class="text-end">
                  <div class="input-group tb-ex-price ms-auto">
                    <input v-model="l.price" v-digits class="form-control tb-num text-end" :class="{ 'is-invalid': lineErr(l, i, 'price') }" inputmode="numeric" :aria-label="t('ex.colPrice')" />
                    <span class="input-group-text">֏</span>
                  </div>
                  <div v-if="lineErr(l, i, 'price')" class="invalid-feedback d-block text-start">{{ lineErr(l, i, 'price') }}</div>
                </td>
                <td class="text-end tb-num fw-medium text-nowrap">{{ dram(amountOf(l)) }}</td>
                <td class="text-end"><TIconButton :icon="IconTrash" :label="t('ex.sl.remove')" @click="lines.splice(i, 1)" /></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="list-group">
          <div v-for="(l, i) in lines" :key="l.key" class="list-group-item d-flex flex-column gap-2">
            <div class="d-flex gap-2 align-items-start">
              <div class="flex-fill min-w-0"><div class="fw-medium lh-sm">{{ name(l.part) }}</div><div class="font-monospace small">{{ l.part.oem_code ?? t('ex.noCode') }}</div></div>
              <TIconButton :icon="IconTrash" :label="t('ex.sl.remove')" @click="lines.splice(i, 1)" />
            </div>
            <TSelect v-model="l.stock" :options="placeOptions(l)" :aria-label="t('ex.colPlace')" :error="lineErr(l, i, 'stock')" class="mb-0" />
            <QtyStepper v-model="l.quantity" class="mb-0" :unit="l.part.unit" hide-label :label="t('ex.colQty')" :error="lineErr(l, i, 'quantity')" />
            <div class="input-group">
              <input v-model="l.price" v-digits class="form-control tb-num text-end" :class="{ 'is-invalid': lineErr(l, i, 'price') }" inputmode="numeric" :aria-label="t('ex.colPrice')" />
              <span class="input-group-text">֏</span>
            </div>
            <div v-if="lineErr(l, i, 'price')" class="invalid-feedback d-block">{{ lineErr(l, i, 'price') }}</div>
            <div class="tb-num text-secondary small">{{ dram(priceOf(l)) }} × {{ qty(l.quantity, l.part.unit) }} = <span class="text-body fw-medium">{{ dram(amountOf(l)) }}</span></div>
          </div>
        </div>
      </template>
      <div class="tb-note-box tb-num d-flex justify-content-between gap-2 fw-bold"><span>{{ t('cs.service.total') }}</span><span>{{ dram(total) }}</span></div>
    </div>

    <div v-else class="d-flex flex-column gap-3">
      <div class="d-flex gap-3">
        <IconReceipt :size="28" class="text-secondary flex-shrink-0" aria-hidden="true" />
        <div>
          <div>{{ confirmText }}</div>
          <div class="text-secondary mt-1">{{ t('ex.sl.confirmRest') }}</div>
        </div>
      </div>
      <div class="tb-note-box tb-num fw-bold fs-3">{{ t('cs.service.total') }} {{ dram(total) }}</div>
    </div>

    <template #footer="{ close }">
      <template v-if="step === 'form'">
        <span v-if="!phone" class="text-secondary tb-num me-auto">{{ t('ex.sl.linesN', { n: lines.length }) }}</span>
        <TButton :class="{ 'flex-fill': phone }" @click="close">{{ t('cs.service.close') }}</TButton>
        <TButton variant="main" :class="{ 'flex-fill': phone }" @click="check">{{ t('ex.sl.sell') }}</TButton>
      </template>
      <template v-else>
        <TButton :class="{ 'flex-fill': phone }" :disabled="sending" @click="step = 'form'">{{ t('ex.sl.back') }}</TButton>
        <TButton variant="main" :class="{ 'flex-fill': phone }" :loading="sending" @click="sell">{{ t('ex.sl.sellTotal', { total: dram(total) }) }}</TButton>
      </template>
    </template>
  </TModal>
</template>
