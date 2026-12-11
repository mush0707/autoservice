<script setup lang="ts">
/**
 * Move a quantity from one place to another (D3 — the approved design's window; B-STOCK-8, -10, -12…15): «Որտեղից» is the
 * place it was opened from, «Ուր» the place picker (a cell or a description, never the same place), the quantity with
 * «Ամբողջը · 4 հավաքածու». More than the place holds is said on the field («A-03-12-ում կա միայն 4 …») and the move stays
 * off; it is one step on the server (less here, more there, never below 0).
 * From «Առանց տեղի» (O12, B-STOCK-24 — what an invoice's «Ստացված» left with no place): the source reads «Առանց տեղի · N»,
 * the whole quantity is offered at once and the hint says the rest stays with no place (AS-009).
 */
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { IconPackageImport } from '@tabler/icons-vue'
import { TButton, TModal, useToasts } from '@/ui'
import PlacePicker, { type PlaceValue } from './PlacePicker.vue'
import QtyStepper from './QtyStepper.vue'
import { fmtQty, fromMilli, qtyError, toMilli } from './logic'
import { useWh } from './useWh'
import type { StockPlace, TreeRow } from './types'

const props = defineProps<{ place: StockPlace | null; places?: StockPlace[]; partName: string; unit: string; tree: TreeRow[] | null }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ 'need-tree': []; saved: [stockId: number | null, source: number | null] }>()
const { t, qty } = useWh()
const toasts = useToasts()

const unplaced = computed(() => !!props.place && !props.place.cell && !props.place.description)
const from = computed(() => props.place?.cell?.full_code ?? props.place?.description?.text ?? t('wh.move.noPlace'))
const to = ref<PlaceValue>({ mode: 'cell', cell: null, desc: '', descNew: false })
const form = useForm({ quantity: '1' })
const clientErr = ref<{ place?: string }>({})
watch(open, (o) => {
  if (!o) return
  // B-PICKER-2: «Բջիջ» first, unless the place it leaves is a description
  to.value = { mode: props.place?.description ? 'desc' : 'cell', cell: null, desc: '', descNew: false }
  // B-STOCK-6's spirit: start at 1, or the whole when the place holds less (never the last window's number)
  // B-STOCK-24: from no place the whole quantity is offered (the common case — B-STOCK-8)
  const have = toMilli(props.place?.quantity ?? '1') ?? 1000
  form.defaults({ quantity: fromMilli(unplaced.value ? have : Math.min(1000, have)) })
  form.reset()
  form.clearErrors()
  clientErr.value = {}
})
const have = computed(() => toMilli(props.place?.quantity ?? '0') ?? 0)
const problem = computed(() => qtyError('move', form.quantity, have.value, props.unit))
const qtyErr = computed(() => {
  if (problem.value === 'whole') return undefined // the stepper says it (D-AS-16, B-STOCK-25)
  if (problem.value === 'tooMuch') return t('wh.move.tooMuch', { place: from.value, qty: qty(props.place?.quantity ?? '0', props.unit), max: fmtQty(props.place?.quantity) })
  if (problem.value) return t('wh.putWin.qtyPositive')
  return form.errors.quantity
})
const target = computed(() => (to.value.mode === 'cell' ? (to.value.cell?.code ?? '') : to.value.desc))
const same = computed(() => (to.value.mode === 'cell' ? !!to.value.cell && to.value.cell.id === props.place?.cell?.id : !!to.value.desc && to.value.desc.toLowerCase() === props.place?.description?.text.toLowerCase()))
const dirty = computed(() => form.isDirty || !!target.value)
/** B-STOCK-12: both places' numbers after the move, before it is sent. */
const result = computed(() => {
  const m = toMilli(form.quantity)
  if (problem.value || m === null || !target.value || same.value) return unplaced.value ? t('wh.move.wholeOffered', { qty: qty(props.place?.quantity ?? '0', props.unit) }) : t('wh.move.hint')
  // the part's other places unknown (Պահեստամասեր's «Տեղադրել»): the destination's numbers are not guessed (B-STOCK-12)
  if (!props.places) return t('wh.move.resultFrom', { from: from.value, a: fmtQty(props.place?.quantity), b: fmtQty(fromMilli(have.value - m)), to: target.value })
  const there = props.places.find((p) =>
    to.value.mode === 'cell' ? p.cell?.id === to.value.cell?.id : p.description?.text.toLowerCase() === to.value.desc.toLowerCase(),
  )
  const thereNow = toMilli(there?.quantity ?? '0') ?? 0
  return t('wh.move.result', {
    from: from.value, a: fmtQty(props.place?.quantity), b: fmtQty(fromMilli(have.value - m)),
    to: target.value, c: fmtQty(fromMilli(thereNow)), d: fmtQty(fromMilli(thereNow + m)),
  })
})

function save() {
  clientErr.value = { place: !target.value ? t('wh.putWin.placeRequired') : same.value ? t('wh.move.same') : undefined }
  if (clientErr.value.place || problem.value || !props.place) return
  const where = target.value
  const amount = form.quantity
  const source = props.place.id
  form
    .transform((d) => ({
      quantity: d.quantity.trim().replace(',', '.'),
      cell_id: to.value.mode === 'cell' ? to.value.cell?.id : undefined,
      description: to.value.mode === 'desc' ? to.value.desc : undefined,
    }))
    .post(`/warehouse/stock/${props.place.id}/move`, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: (pg) => {
        toasts.show('success', t(unplaced.value ? 'wh.move.placed' : 'wh.move.done', { qty: qty(amount, props.unit), place: where }))
        open.value = false
        emit('saved', (pg.props.flash as { id?: number } | null)?.id ?? null, source)
      },
    })
}
const err = (k: string) => (form.errors as Record<string, string>)[k]
</script>

<template>
  <TModal v-model:open="open" :title="t('wh.move.title')" :dirty="dirty" :close-on-outside="false" :persistent="form.processing">
    <form id="tb-move-form" class="d-flex flex-column gap-3" novalidate @submit.prevent="save">
      <div class="fw-medium">{{ partName }}</div>
      <div>
        <div class="form-label">{{ t('wh.move.from') }}</div>
        <div class="form-control bg-body-secondary d-flex gap-2 align-items-center" :class="{ 'font-monospace': !unplaced }" aria-readonly="true">
          <IconPackageImport v-if="unplaced" :size="18" class="text-secondary" aria-hidden="true" />{{ from }} · {{ place ? qty(place.quantity, unit) : '' }}
        </div>
      </div>
      <PlacePicker
        v-model="to"
        id-prefix="move"
        :tree="tree"
        :exclude="place?.cell?.id ?? null"
        :error-cell="clientErr.place || err('cell_id')"
        :error-desc="clientErr.place || err('description')"
        @need-tree="emit('need-tree')"
      />
      <div>
        <QtyStepper v-model="form.quantity" :unit="unit" :label="t('wh.putWin.qty')" :error="qtyErr" :hint="result" />
        <TButton v-if="place" size="sm" class="mt-2" @click="form.quantity = fmtQty(place.quantity).replace(/\s/g, '')">{{ t('wh.move.all', { qty: qty(place.quantity, unit) }) }}</TButton>
      </div>
    </form>
    <template #footer="{ close }">
      <TButton :disabled="form.processing" @click="close">{{ t('wh.cancel') }}</TButton>
      <TButton variant="main" type="submit" form="tb-move-form" :loading="form.processing" :disabled="!!problem">{{ t('wh.move.title') }}</TButton>
    </template>
  </TModal>
</template>
