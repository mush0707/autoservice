<script setup lang="ts">
/**
 * Պատվերներ — O2 / O3, the order's form as a page (the approved design: a China order is often dozens of lines, the
 * search needs the width and a draft its own address — B-FORM-1, B-PAGE-1): the supplier (the active ones; empty allowed
 * in a draft) and the scenario; the lines — «Ավելացնել պահեստամաս» searches the library by name, any code, an old code or
 * a model (`/warehouse/lookup/parts`): a part without its code stays greyed «Կոդ չկա · Առանց կոդի չի պատվիրվում», one
 * already in the order «Արդեն պատվերում է» (B-AUTO-12, -13, D-AS-11); a found old code says «հին կոդ … → …» (B-CODE-10).
 * Each line has the stepper and its unit (B-STOCK-7, -9) and a bordered remove. The foot sticks (B-FORM-9): the lines and
 * units, then «Պահպանել սևագիր» + the main «Ուղարկել սպասման» (a draft), or «Պահպանել փոփոխությունները» (waiting). Sending
 * to waiting needs the supplier and a line, said on their fields (G-UX-05, B-FORM-5); the server's refusals land on their
 * fields too. Leaving with changes asks the guard (B-GUARD-3); a save opens the order's page (B-FORM-7).
 */
import { computed, ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import { IconArrowLeft, IconList, IconPackage, IconSend, IconTrash } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TAutocomplete, TBadge, TButton, TEmptyState, TIconButton, TSelect, useMedia, useToasts, useUnsavedGuard, PHONE, afterPress, type AcItem, type AcSource } from '@/ui'
import QtyStepper from '@/warehouse/QtyStepper.vue'
import { fitsUnit, fmtQty, fromMilli, toMilli } from '@/warehouse/logic'
import { linesSummary } from '@/orders/logic'
import StatusBadge from '@/orders/StatusBadge.vue'
import { useOrders } from '@/orders/useOrders'
import type { OrderRow, PartRef, Scenario, SupplierRow } from '@/orders/types'

const props = defineProps<{
  order: (OrderRow & { lines: { id: number; part: PartRef; quantity: string }[] }) | null
  suppliers: SupplierRow[]
  scenarios: Scenario[]
}>()
const { t, en, partName, wholeErr } = useOrders()
const toasts = useToasts()
const phone = useMedia(PHONE)

interface FormLine { part: PartRef; quantity: string }
const form = useForm<{ supplier_id: string; lines: FormLine[] }>({
  supplier_id: props.order?.supplier ? String(props.order.supplier.id) : '',
  lines: props.order?.lines.map((l) => ({ part: l.part, quantity: l.quantity })) ?? [],
})
const isDraft = computed(() => !props.order || props.order.status === 'draft')
const scenario = computed(() => props.order?.scenario ?? props.scenarios[0] ?? null)
const scenarioText = computed(() => (scenario.value ? (en.value && scenario.value.name_en) || scenario.value.name_hy : t('orders.scenarioCn')))
const supplierOptions = computed(() => [
  { value: '', label: t('orders.form.supplierPick') },
  ...props.suppliers.map((s) => ({ value: String(s.id), label: s.is_active ? s.name : t('orders.list.archivedMark', { name: s.name }) })),
])

/* ── the part search (B-AUTO-12, -13; empty — the 10 latest under «Վերջինները», B-AUTO-2, D-AS-27) ── */
interface Found { id: number; name_hy: string; name_en: string | null; oem_code: string | null; unit: string; old_code: string | null; models?: string[] }
const partSource: AcSource = async (q, signal) => {
  const r = await fetch(`/warehouse/lookup/parts?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal })
  const d = (await r.json()) as { data: Found[] }
  const inOrder = new Set(form.lines.map((l) => l.part.id))
  const items = d.data.map((p) => {
    const why = !p.oem_code ? t('orders.form.noCode') : inOrder.has(p.id) ? t('orders.form.inOrder') : undefined
    return { value: String(p.id), label: partName(p), disabled: why, data: p } satisfies AcItem
  })
  // the latest keep their order, newest first (B-AUTO-2); a search puts the ones that can be picked first (the design's order)
  return q ? [...items.filter((i) => !i.disabled), ...items.filter((i) => i.disabled)] : items
}
const found = (it: AcItem) => it.data as Found
const picked = computed<AcItem | null>({
  get: () => null,
  set: (it) => {
    if (!it) return
    const p = found(it)
    if (!p.oem_code || form.lines.some((l) => l.part.id === p.id)) return
    form.lines = [...form.lines, { part: { id: p.id, name_hy: p.name_hy, name_en: p.name_en, oem_code: p.oem_code, unit: p.unit, models: p.models ?? [] }, quantity: '1' }]
    form.clearErrors('lines')
  },
})
function remove(i: number) {
  form.lines = form.lines.filter((_, j) => j !== i)
}

/* ── errors on their fields ── */
const clientErr = computed(() => ({
  // a waiting order keeps its supplier as sending it there needed (O3)
  supplier: showErr.value && (wantWaiting.value || !isDraft.value) && !form.supplier_id ? t('orders.form.supplierErr') : undefined,
  lines: showErr.value && !form.lines.length ? t('orders.form.linesErr') : undefined,
}))
const errs = computed(() => form.errors as Record<string, string>)
const lineErr = (i: number) => {
  const q = form.lines[i]!.quantity
  const m = toMilli(q)
  if (showErr.value && (m === null || m <= 0)) return t('orders.form.qtyErr')
  if (!fitsUnit(q, form.lines[i]!.part.unit)) return wholeErr(form.lines[i]!.part.unit) // D-AS-16
  return errs.value[`lines.${i}.quantity`] ?? errs.value[`lines.${i}.part_id`]
}
const supplierError = computed(() => clientErr.value.supplier ?? errs.value.supplier_id)
const linesError = computed(() => clientErr.value.lines ?? errs.value.lines ?? errs.value.status)
const sum = computed(() => linesSummary(form.lines))

/* ── the save ── */
const showErr = ref(false)
const wantWaiting = ref(false)
const dirty = computed(() => form.isDirty)
const guard = useUnsavedGuard(dirty)
function save(toWaiting: boolean) {
  wantWaiting.value = toWaiting
  showErr.value = true
  const badQty = form.lines.some((l) => !(toMilli(l.quantity) ?? 0) || !fitsUnit(l.quantity, l.part.unit))
  if (!form.lines.length || badQty || ((toWaiting || !isDraft.value) && !form.supplier_id)) return
  const data = (d: { supplier_id: string; lines: FormLine[] }) => ({
    supplier_id: d.supplier_id ? Number(d.supplier_id) : null,
    lines: d.lines.map((l) => ({ part_id: l.part.id, quantity: fromMilli(toMilli(l.quantity) ?? 0) })),
    to_waiting: toWaiting,
  })
  const done = (id: number, number: string) => {
    guard.release()
    toasts.show('success', !props.order ? (toWaiting ? t('orders.form.sent', { number }) : t('orders.form.savedDraft', { number })) : toWaiting ? t('orders.form.sent', { number }) : t('orders.form.saved'))
    if (props.order) router.visit(`/orders/${id}`)
  }
  if (!props.order) {
    form.transform(data).post('/orders', {
      onSuccess: (pg) => {
        const o = (pg.props as { order?: { id: number; number: string } }).order
        done(o?.id ?? 0, o?.number ?? '')
      },
    })
  } else {
    const o = props.order
    form.transform(data).put(`/orders/${o.id}`, { preserveScroll: true, onSuccess: () => done(o.id, o.number) })
  }
}
const back = () => afterPress(() => router.visit(props.order ? `/orders/${props.order.id}` : '/orders'))
const crumbs = computed(() =>
  props.order
    ? [{ label: t('nav.home'), to: '/admin' }, { label: t('orders.title'), to: '/orders' }, { label: props.order.number, to: `/orders/${props.order.id}` }, { label: t('orders.form.editCrumb') }]
    : [{ label: t('nav.home'), to: '/admin' }, { label: t('orders.title'), to: '/orders' }, { label: t('orders.form.newTitle') }],
)
</script>

<template>
  <Head :title="order ? order.number : t('orders.form.newTitle')" />
  <PageHeader
    :title="order ? order.number : t('orders.form.newTitle')"
    :mono="!!order"
    :crumbs="crumbs"
    :sub="order ? t('orders.form.editingSub', { scenario: scenarioText }) : scenarioText"
  >
    <template #badge><StatusBadge :status="order?.status ?? 'draft'" /></template>
    <template #actions>
      <TButton :icon="IconArrowLeft" @click="back">{{ t('orders.back') }}</TButton>
    </template>
  </PageHeader>
  <div class="page-body">
    <div class="container-xl">
      <!-- not a <form>: Enter in the part search (a scanner's Enter) must never save the order (B-FIELD-6) -->
      <div class="d-flex flex-column gap-3" style="max-width: 1040px">
        <div class="card">
          <div class="card-body">
            <div class="row g-3">
              <div class="col-12 col-sm-6">
                <TSelect v-model="form.supplier_id" :options="supplierOptions" :label="t('orders.form.supplier')" :error="supplierError" :hint="isDraft ? t('orders.form.supplierHint') : undefined" />
              </div>
              <div class="col-12 col-sm-6">
                <TSelect :model-value="String(scenario?.id ?? '')" :options="scenario ? [{ value: String(scenario.id), label: scenarioText }] : []" :label="t('orders.form.scenario')" :hint="t('orders.form.scenarioHint')" />
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h3 class="card-title">{{ t('orders.form.lines') }}</h3>
            <span class="badge bg-secondary-lt ms-2 tb-num">{{ form.lines.length }}</span>
          </div>
          <div class="card-body border-bottom pb-0">
            <TAutocomplete v-model="picked" :source="partSource" :label="t('orders.form.addPart')" :placeholder="t('orders.form.partSearch')" :error="linesError" :empty-heading="t('ui.latest')">
              <template #item="{ item }">
                <span class="d-flex gap-3 align-items-start w-100 text-wrap">
                  <IconPackage :size="20" class="text-secondary mt-1 flex-shrink-0" aria-hidden="true" />
                  <span class="flex-fill min-w-0 d-block">
                    <span class="fw-medium d-block tb-ac-label">{{ item.label }}</span>
                    <span class="d-block small">
                      <span v-if="found(item).oem_code" class="font-monospace">{{ found(item).oem_code }}</span>
                      <TBadge v-else tone="gray">{{ t('orders.form.noCode') }}</TBadge>
                      <span v-if="found(item).old_code && found(item).oem_code" class="text-secondary"> · {{ t('orders.form.oldCode', { old: found(item).old_code, code: found(item).oem_code }) }}</span>
                    </span>
                    <span v-if="found(item).models?.length" class="d-flex flex-wrap gap-1 mt-1">
                      <span v-for="m in found(item).models" :key="m" class="badge bg-blue-lt">{{ m }}</span>
                    </span>
                  </span>
                  <span v-if="item.disabled" class="text-secondary small text-end flex-shrink-0" style="max-width: 150px">
                    {{ found(item).oem_code ? t('orders.form.inOrder') : t('orders.form.noCodeRight') }}
                  </span>
                </span>
              </template>
            </TAutocomplete>
          </div>

          <TEmptyState v-if="!form.lines.length" :icon="IconList" :title="t('orders.form.noLines')" :text="t('orders.form.noLinesHint')" />
          <div v-else-if="!phone" class="table-responsive">
            <table class="table table-vcenter card-table m-0">
              <thead>
                <tr>
                  <th class="text-end" style="width: 5%">#</th>
                  <th style="width: 52%">{{ t('orders.form.part') }}</th>
                  <th style="width: 33%">{{ t('orders.form.qty') }}</th>
                  <th class="text-end" style="width: 10%"><span class="visually-hidden">{{ t('ui.actions') }}</span></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(l, i) in form.lines" :key="l.part.id">
                  <td class="text-end tb-num text-secondary">{{ i + 1 }}</td>
                  <td>
                    <div class="fw-medium lh-sm">{{ partName(l.part) }}</div>
                    <div class="small"><span class="font-monospace">{{ l.part.oem_code }}</span><span v-if="l.part.models?.length" class="text-secondary"> · {{ l.part.models.join(', ') }}</span></div>
                  </td>
                  <td><QtyStepper v-model="l.quantity" :unit="l.part.unit" :label="t('orders.form.qty')" hide-label :error="lineErr(i)" /></td>
                  <td class="text-end"><TIconButton :icon="IconTrash" :label="t('orders.form.removeLine')" @click="remove(i)" /></td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="list-group list-group-flush">
            <div v-for="(l, i) in form.lines" :key="l.part.id" class="list-group-item">
              <div class="fw-medium lh-sm">{{ partName(l.part) }}</div>
              <div class="small"><span class="font-monospace">{{ l.part.oem_code }}</span><span v-if="l.part.models?.length" class="text-secondary"> · {{ l.part.models.join(', ') }}</span></div>
              <div class="d-flex gap-2 align-items-start mt-2">
                <div class="flex-fill"><QtyStepper v-model="l.quantity" :unit="l.part.unit" :label="t('orders.form.qty')" hide-label :error="lineErr(i)" /></div>
                <TIconButton :icon="IconTrash" :label="t('orders.form.removeLine')" @click="remove(i)" />
              </div>
            </div>
          </div>
        </div>

        <div class="tb-sticky-foot">
          <div class="text-secondary tb-num" style="flex: 1 1 180px">
            {{ form.lines.length ? t('orders.form.sum', { n: sum.lines, u: fmtQty(fromMilli(sum.units)) }) : t('orders.form.noLines') }}
          </div>
          <template v-if="isDraft">
            <TButton :class="{ 'flex-fill': phone }" :loading="form.processing && !wantWaiting" :disabled="form.processing" @click="save(false)">{{ t('orders.form.saveDraft') }}</TButton>
            <TButton variant="main" :class="{ 'flex-fill': phone }" :icon="IconSend" :loading="form.processing && wantWaiting" :disabled="form.processing" @click="save(true)">{{ t('orders.form.sendWait') }}</TButton>
          </template>
          <TButton v-else variant="main" :class="{ 'flex-fill': phone }" :loading="form.processing" @click="save(false)">{{ t('orders.form.saveChanges') }}</TButton>
        </div>
      </div>
    </div>
  </div>
</template>
