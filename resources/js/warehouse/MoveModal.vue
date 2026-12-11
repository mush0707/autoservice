<script setup lang="ts">
/**
 * Move a quantity from one place to another (D3 — the approved design's window; B-STOCK-8, -10, -12…15): «Որտեղից» is the
 * place it was opened from, «Ուր» the place picker (a cell or a description, never the same place), the quantity with
 * «Ամբողջը · 4 հավաքածու». More than the place holds is said on the field («A-03-12-ում կա միայն 4 …») and the move stays
 * off; it is one step on the server (less here, more there, never below 0).
 */
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { TButton, TModal, useToasts } from '@/ui'
import PlacePicker, { type PlaceValue } from './PlacePicker.vue'
import QtyStepper from './QtyStepper.vue'
import { fmtQty, qtyError, toMilli } from './logic'
import { useWh } from './useWh'
import type { StockPlace, TreeRow } from './types'

const props = defineProps<{ place: StockPlace | null; partName: string; unit: string; tree: TreeRow[] | null }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ 'need-tree': []; saved: [stockId: number | null] }>()
const { t, qty } = useWh()
const toasts = useToasts()

const from = computed(() => props.place?.cell?.full_code ?? props.place?.description?.text ?? '')
const to = ref<PlaceValue>({ mode: 'cell', cell: null, desc: '' })
const form = useForm({ quantity: '1' })
const clientErr = ref<{ place?: string }>({})
watch(open, (o) => {
  if (!o) return
  // B-PICKER-2: «Բջիջ» first, unless the place it leaves is a description
  to.value = { mode: props.place?.description ? 'desc' : 'cell', cell: null, desc: '' }
  form.reset()
  form.clearErrors()
  clientErr.value = {}
})
const have = computed(() => toMilli(props.place?.quantity ?? '0') ?? 0)
const problem = computed(() => qtyError('move', form.quantity, have.value))
const qtyErr = computed(() => {
  if (problem.value === 'tooMuch') return t('wh.move.tooMuch', { place: from.value, qty: qty(props.place?.quantity ?? '0', props.unit), max: fmtQty(props.place?.quantity) })
  if (problem.value) return t('wh.putWin.qtyPositive')
  return form.errors.quantity
})
const target = computed(() => (to.value.mode === 'cell' ? (to.value.cell?.code ?? '') : to.value.desc))
const same = computed(() => (to.value.mode === 'cell' ? !!to.value.cell && to.value.cell.id === props.place?.cell?.id : !!to.value.desc && to.value.desc.toLowerCase() === props.place?.description?.text.toLowerCase()))
const dirty = computed(() => form.isDirty || !!target.value)

function save() {
  clientErr.value = { place: !target.value ? t('wh.putWin.placeRequired') : same.value ? t('wh.move.same') : undefined }
  if (clientErr.value.place || problem.value || !props.place) return
  const where = target.value
  const amount = form.quantity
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
        toasts.show('success', t('wh.move.done', { qty: qty(amount, props.unit), place: where }))
        form.defaults()
        open.value = false
        emit('saved', (pg.props.flash as { id?: number } | null)?.id ?? null)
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
        <div class="form-control font-monospace bg-body-secondary" aria-readonly="true">{{ from }} · {{ place ? qty(place.quantity, unit) : '' }}</div>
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
        <QtyStepper v-model="form.quantity" :unit="unit" :label="t('wh.putWin.qty')" :error="qtyErr" :hint="t('wh.move.hint')" />
        <TButton v-if="place" size="sm" class="mt-2" @click="form.quantity = fmtQty(place.quantity).replace(/\s/g, '')">{{ t('wh.move.all', { qty: qty(place.quantity, unit) }) }}</TButton>
      </div>
    </form>
    <template #footer="{ close }">
      <TButton :disabled="form.processing" @click="close">{{ t('wh.cancel') }}</TButton>
      <TButton variant="main" type="submit" form="tb-move-form" :loading="form.processing" :disabled="!!problem">{{ t('wh.move.title') }}</TButton>
    </template>
  </TModal>
</template>
