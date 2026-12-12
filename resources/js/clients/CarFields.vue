<script setup lang="ts">
/**
 * C4's fields (B-CAR-2), in the car's window and in C2's panel (the first car): the make → the model (the warehouse's —
 * «Մոդելները՝ Պահեստի մակնիշներից»), the year, the plate, the VIN with its counter (17), the mileage in km, a note. Two
 * columns, one on a phone (B-FORM-2); each refusal on its field (G-UX-05) — `errors` keyed as the server sends them, under
 * `prefix` (`car.` in C2). A VIN another car holds names it with its link (B-CAR-3, B-CLIENT-5).
 */
import { computed, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { TInput, TSelect, vDigits } from '@/ui'
import { vinCount, type CarDraft } from './logic'
import { useCs } from './useCs'
import type { MakeOption } from './types'

const props = withDefaults(defineProps<{ makes: MakeOption[]; errors?: Record<string, string>; prefix?: string; vinLink?: { href: string; label: string } | null; withNote?: boolean }>(), {
  errors: () => ({}),
  prefix: '',
  vinLink: null,
  withNote: true,
})
const car = defineModel<CarDraft>({ required: true })
const { t } = useCs()

const makeOf = (modelId: string) => props.makes.find((m) => m.models.some((x) => String(x.id) === modelId))
const make = ref(String(makeOf(car.value.model_id)?.id ?? ''))
watch(() => car.value.model_id, (id) => {
  const m = makeOf(id)
  if (m) make.value = String(m.id)
})
const makeOptions = computed(() => props.makes.map((m) => ({ value: String(m.id), label: m.name })))
const modelOptions = computed(() => (props.makes.find((m) => String(m.id) === make.value)?.models ?? []).map((x) => ({ value: String(x.id), label: x.name })))
function pickMake(v: string) {
  make.value = v
  if (!modelOptions.value.some((o) => o.value === car.value.model_id)) car.value = { ...car.value, model_id: modelOptions.value.length === 1 ? modelOptions.value[0]!.value : '' }
}
const err = (k: string) => props.errors[`${props.prefix}${k}`]
const set = (k: keyof CarDraft, v: string) => (car.value = { ...car.value, [k]: v })
</script>

<template>
  <div class="row g-3">
    <div class="col-12 col-sm-6">
      <TSelect :model-value="make" :options="makeOptions" :label="t('cs.clients.make')" required :placeholder="t('cs.clients.pickMake')" :error="!make ? err('model_id') : undefined" @update:model-value="pickMake" />
    </div>
    <div class="col-12 col-sm-6">
      <TSelect
        :model-value="car.model_id"
        :options="modelOptions"
        :label="t('cs.clients.model')"
        required
        :placeholder="t('cs.clients.pickModel')"
        :disabled="!make"
        :hint="t('cs.clients.modelsFromWh')"
        :error="make ? err('model_id') : undefined"
        @update:model-value="set('model_id', $event)"
      />
    </div>
    <div class="col-12 col-sm-6">
      <TInput v-digits :model-value="car.year" :label="t('cs.clients.year')" inputmode="numeric" :error="err('year')" @update:model-value="set('year', $event)" />
    </div>
    <div class="col-12 col-sm-6">
      <TInput :model-value="car.plate" :label="t('cs.clients.plate')" placeholder="35 OO 123" class="tb-mono-field" :error="err('plate')" @update:model-value="set('plate', $event)" />
    </div>
    <div class="col-12">
      <TInput :model-value="car.vin" label="VIN" class="tb-mono-field" :hint="`${vinCount(car.vin)} / 17`" :error="err('vin')" @update:model-value="set('vin', $event)" />
      <Link v-if="err('vin') && vinLink" :href="vinLink.href" class="small fw-medium">{{ vinLink.label }}</Link>
    </div>
    <div class="col-12 col-sm-6">
      <TInput v-digits :model-value="car.mileage" :label="t('cs.clients.mileage')" inputmode="numeric" :error="err('mileage')" @update:model-value="set('mileage', $event)">
        <template #append><span class="px-2 text-secondary">{{ t('cs.clients.km') }}</span></template>
      </TInput>
    </div>
    <div v-if="withNote" class="col-12">
      <TInput :model-value="car.note" :label="t('cs.clients.note')" :error="err('note')" @update:model-value="set('note', $event)" />
    </div>
  </div>
</template>
