<script setup lang="ts">
/**
 * Put a part in place (D1, B3 — the approved design's window, 560 px; B-STOCK-1, -4, -5, -7…10, -12…18, B-PICKER-*).
 * From the part's page it shows the part, its total now, the place picker and the quantity; from a cell (A7) the cell is
 * fixed and the part is chosen by name or code. Before the save it says what will happen: «A-03-12-ում արդեն կա 4 →
 * կդառնա 6», «Նոր տեղ…», «Նոր նկարագիրը կավելանա գրադարանին» (B-STOCK-12). The save is pending at once and cannot be sent
 * twice; the page's numbers change only after the server's answer (B-STOCK-14, B-NEVER-8); a refusal stays on its field.
 */
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { TAutocomplete, TButton, TModal, useToasts, type AcItem, type AcSource } from '@/ui'
import PlacePicker, { type PlaceValue } from './PlacePicker.vue'
import QtyStepper from './QtyStepper.vue'
import { fmtQty, fromMilli, qtyError, toMilli } from './logic'
import { useWh } from './useWh'
import type { StockPlace, TreeRow } from './types'

export interface PutPart { id: number; name: string; oem: string | null; unit: string; total: string }
const props = defineProps<{ part?: PutPart | null; cell?: { id: number; full_code: string } | null; places?: StockPlace[]; tree?: TreeRow[] | null }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ 'need-tree': []; saved: [stockId: number | null, place: string] }>()
const { t, qty, name } = useWh()
const toasts = useToasts()

const start = (): PlaceValue => ({ mode: 'cell', cell: props.cell ? { id: props.cell.id, code: props.cell.full_code } : null, desc: '', descNew: false })
const place = ref<PlaceValue>(start())
const form = useForm({ part_id: 0, quantity: '1', cell_id: null as number | null, description: '' })
const chosenPart = ref<(PutPart & { item: AcItem }) | null>(null)
const clientErr = ref<{ place?: string; quantity?: string; part?: string }>({})
watch(open, (o) => {
  if (!o) return
  place.value = start()
  form.defaults({ part_id: 0, quantity: '1', cell_id: null, description: '' })
  form.reset()
  form.clearErrors()
  chosenPart.value = null
  clientErr.value = {}
})
const part = computed<PutPart | null>(() => props.part ?? chosenPart.value)

/* the part, when the window opens from a cell */
const partSource: AcSource = async (q, signal) => {
  const r = await fetch(`/warehouse/lookup/parts?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal })
  const d = (await r.json()) as { data: { id: number; name_hy: string; name_en: string | null; oem_code: string | null; unit: string; total: string }[] }
  return d.data.map((p) => ({ value: JSON.stringify({ id: p.id, name: name(p), oem: p.oem_code, unit: p.unit, total: p.total }), label: name(p), hint: [p.oem_code, qty(p.total, p.unit)].filter(Boolean).join(' · ') }))
}
const partItem = computed<AcItem | null>({
  get: () => chosenPart.value?.item ?? null,
  set: (it) => (chosenPart.value = it ? { ...(JSON.parse(it.value) as PutPart), item: it } : null),
})

/** B-STOCK-12: the result before the save. */
const note = computed(() => {
  const p = part.value
  if (!p) return ''
  if (place.value.mode === 'desc') return place.value.desc && place.value.descNew ? t('wh.putWin.newDesc') : ''
  if (!props.places) return ''
  if (place.value.mode === 'cell' && place.value.cell) {
    const here = (props.places ?? []).find((s) => s.cell?.id === place.value.cell!.id)
    const add = toMilli(form.quantity) ?? 0
    if (!here) return t('wh.putWin.newPlace', { code: place.value.cell.code })
    return t('wh.putWin.already', { code: place.value.cell.code, have: qty(here.quantity, p.unit), will: qty(fromMilli((toMilli(here.quantity) ?? 0) + add), p.unit) })
  }
  return ''
})
const placeLabel = computed(() => (place.value.mode === 'cell' ? (place.value.cell?.code ?? '') : place.value.desc))
const dirty = computed(() => form.isDirty || !!place.value.cell !== !!props.cell || !!place.value.desc || !!chosenPart.value)

function submit() {
  const p = part.value
  const qErr = qtyError('add', form.quantity)
  clientErr.value = {
    part: p ? undefined : t('wh.putWin.partRequired'),
    place: placeLabel.value ? undefined : t('wh.putWin.placeRequired'),
    quantity: qErr ? t('wh.putWin.qtyPositive') : undefined,
  }
  if (!p || clientErr.value.place || clientErr.value.quantity) return
  const where = placeLabel.value
  form
    .transform((d) => ({
      part_id: p.id,
      quantity: d.quantity.trim().replace(',', '.'),
      cell_id: place.value.mode === 'cell' ? place.value.cell?.id : undefined,
      description: place.value.mode === 'desc' ? place.value.desc : undefined,
    }))
    .post('/warehouse/stock', {
      preserveScroll: true,
      preserveState: true,
      onSuccess: (pg) => {
        toasts.show('success', t('wh.putWin.done', { qty: qty(fmtQty(form.quantity), p.unit), place: where }))
        const id = (pg.props.flash as { id?: number } | null)?.id ?? null
        open.value = false
        emit('saved', id, where)
      },
    })
}
const err = (k: string) => (form.errors as Record<string, string>)[k]
</script>

<template>
  <TModal v-model:open="open" :title="t('wh.putWin.title')" :dirty="dirty" :close-on-outside="false" :persistent="form.processing">
    <form id="tb-put-form" class="d-flex flex-column gap-3" novalidate @submit.prevent="submit">
      <div v-if="props.part" class="d-flex gap-3 align-items-center">
        <div class="min-w-0">
          <div class="fw-medium">{{ props.part.name }}</div>
          <div class="font-monospace text-secondary small">{{ props.part.oem ?? '—' }} · {{ t('wh.putWin.now', { qty: qty(props.part.total, props.part.unit) }) }}</div>
        </div>
      </div>
      <template v-else>
        <div v-if="cell" class="text-secondary">{{ t('wh.cell.title', { code: cell.full_code }) }}</div>
        <div v-if="cell && err('cell_id')" class="alert alert-danger mb-0" role="alert">{{ err('cell_id') }}</div>
        <TAutocomplete
          v-model="partItem"
          id="put-part"
          :source="partSource"
          :label="t('wh.putWin.part')"
          :placeholder="t('wh.putWin.partPh')"
          :min-chars="1"
          :error="clientErr.part || err('part_id')"
        />
      </template>
      <PlacePicker
        v-if="!cell"
        v-model="place"
        id-prefix="put"
        :tree="tree ?? null"
        :error-cell="clientErr.place || err('cell_id')"
        :error-desc="clientErr.place || err('description')"
        @need-tree="emit('need-tree')"
      />
      <QtyStepper
        v-model="form.quantity"
        :unit="part?.unit ?? 'հատ'"
        :label="t('wh.putWin.qty')"
        :error="clientErr.quantity || err('quantity')"
        :hint="note"
      />
    </form>
    <template #footer="{ close }">
      <TButton :disabled="form.processing" @click="close">{{ t('wh.cancel') }}</TButton>
      <TButton variant="main" type="submit" form="tb-put-form" :loading="form.processing">{{ t('wh.put') }}</TButton>
    </template>
  </TModal>
</template>
