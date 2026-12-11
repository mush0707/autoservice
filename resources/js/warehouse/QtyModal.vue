<script setup lang="ts">
/**
 * Change the quantity in one place (D2 — the approved design: a 460 px window; B-STOCK-10, -11, -13…15). It says what the
 * place holds now and what it will hold («4 → 6»); the same number keeps «Պահպանել» off; 0 asks once, naming the place and
 * what stays elsewhere (the design's «Հանե՞լ A-03-12-ից» — B-STOCK-16 as amended), then removes the part from that place.
 */
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { TButton, TConfirmDialog, TInput, TModal, useToasts, vDigits } from '@/ui'
import { countsWhole, fmtQty, qtyError, toMilli } from './logic'
import { useWh } from './useWh'
import type { StockPlace } from './types'

const props = defineProps<{ place: StockPlace | null; partName: string; unit: string; others: StockPlace[] }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ saved: [stockId: number | null] }>()
const { t, qty, unit: unitText, wholeErr } = useWh()
const toasts = useToasts()

const label = (p: StockPlace | null) => p?.cell?.full_code ?? p?.description?.text ?? ''
const where = computed(() => label(props.place))
const form = useForm({ quantity: '' })
const confirmZero = ref(false)
watch(open, (o) => {
  if (!o || !props.place) return
  form.defaults({ quantity: fmtQty(props.place.quantity).replace(/\s/g, '') })
  form.reset()
  form.clearErrors()
})
const have = computed(() => toMilli(props.place?.quantity ?? '0') ?? 0)
const problem = computed(() => qtyError('set', form.quantity, have.value, props.unit))
const error = computed(() =>
  problem.value === 'invalid' ? t('wh.qty.invalid') : problem.value === 'whole' ? wholeErr(props.unit) : form.errors.quantity,
)
/** D-AS-16, B-STOCK-25: a unit counted whole takes digits only. */
const whole = computed(() => countsWhole(props.unit))
const refused = ref(false) // B-FIELD-8: a refused point said until the field is left
const zero = computed(() => toMilli(form.quantity) === 0)
const rest = computed(() => props.others.filter((o) => o.id !== props.place?.id).map((o) => `${label(o)} · ${qty(o.quantity, props.unit)}`).join(', '))

function save() {
  if (problem.value || !props.place) return
  if (zero.value && !confirmZero.value) {
    confirmZero.value = true
    return
  }
  const was = where.value
  const to = form.quantity
  form.transform((d) => ({ quantity: d.quantity.trim().replace(',', '.') })).put(`/warehouse/stock/${props.place.id}`, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (pg) => {
      confirmZero.value = false
      toasts.show('success', toMilli(to) === 0 ? t('wh.qty.removed', { place: was }) : t('wh.qty.changed', { place: was, qty: qty(to, props.unit) }))
      open.value = false
      emit('saved', (pg.props.flash as { id?: number } | null)?.id ?? null)
    },
    onError: () => (confirmZero.value = false),
  })
}
</script>

<template>
  <TModal v-model:open="open" size="sm" :title="t('wh.qty.title', { place: where })" :dirty="form.isDirty" :close-on-outside="false" :persistent="form.processing">
    <form id="tb-qty-form" class="d-flex flex-column gap-3" novalidate @submit.prevent="save">
      <div class="text-secondary">{{ t('wh.qty.lead', { place: where, qty: place ? qty(place.quantity, unit) : '' }) }}</div>
      <TInput
        v-model="form.quantity"
        v-digits="whole"
        :inputmode="whole ? 'numeric' : 'decimal'"
        :label="t('wh.qty.label')"
        :error="error"
        :hint="refused && !error ? wholeErr(unit) : undefined"
        autofocus
        @digits-refused="refused = true"
        @focusout="refused = false"
      >
        <template #append><span class="px-2">{{ unitText(unit) }}</span></template>
      </TInput>
      <div class="visually-hidden" role="status" aria-live="polite">{{ refused && !error ? wholeErr(unit) : '' }}</div>
      <div v-if="!error && place" class="form-hint" style="margin-top: -0.5rem">
        {{ problem === 'same' ? t('wh.qty.same') : t('wh.qty.hint', { from: fmtQty(place.quantity), to: fmtQty(form.quantity) }) }}
      </div>
    </form>
    <template #footer="{ close }">
      <TButton :disabled="form.processing" @click="close">{{ t('wh.cancel') }}</TButton>
      <TButton variant="main" type="submit" form="tb-qty-form" :loading="form.processing" :disabled="!!problem">{{ t('wh.save') }}</TButton>
    </template>
  </TModal>
  <TConfirmDialog
    v-model:open="confirmZero"
    :title="t('wh.qty.zeroTitle', { place: where })"
    :text="`${t('wh.qty.zeroText', { name: partName, place: where })} ${rest ? t('wh.qty.zeroRest', { rest }) : t('wh.qty.zeroNone')}`"
    :confirm-label="t('wh.qty.zeroOk', { place: where })"
    :loading="form.processing"
    @confirm="save"
  />
</template>
