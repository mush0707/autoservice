<script setup lang="ts">
/** The quantity stepper (B-STOCK-7, -9, -17 as amended by AS-003): − and + (one press = 1 of any unit, a fraction or a
 *  large number is typed), the field between them, the unit beside it all the time; the error under it (B-STOCK-13).
 *  A unit counted whole («հատ», «հավաքածու» — D-AS-16) takes digits only (B-STOCK-25, B-FIELD-8): the numeric keyboard,
 *  no point typed or pasted (the refusal said under the field until it is left); a fraction that is there anyway (the
 *  part changed under it) is said under the field as an error.
 *  One row at every width — − · number · unit · + — never wrapped (B-STOCK-26, D-AS-35). */
import { computed, ref, useId, watch } from 'vue'
import { IconMinus, IconPlus } from '@tabler/icons-vue'
import { vDigits, vPress } from '@/ui'
import { countsWhole, fitsUnit, step } from './logic'
import { useWh } from './useWh'

/* `hideLabel`: inside a table's cell the column names it (the label stays for a screen reader); `disabled`: a remaining
   line not picked (B-REMAIN-5) — AS-009. */
const props = withDefaults(defineProps<{ unit: string; label: string; error?: string; hint?: string; min?: number; hideLabel?: boolean; disabled?: boolean }>(), { min: 1000 })
const model = defineModel<string>({ required: true })
const { t, unit: unitText, wholeErr } = useWh()
const uid = useId()
const whole = computed(() => countsWhole(props.unit))
/* B-FIELD-8: a refused point or comma is said under the field until the field is left (or the unit takes decimals) */
const refused = ref(false)
watch(whole, (w) => !w && (refused.value = false))
const note = computed(() => (refused.value && !props.error ? wholeErr(props.unit) : undefined))
const shown = computed(() => props.error || (fitsUnit(model.value, props.unit) ? undefined : wholeErr(props.unit)))
</script>

<template>
  <div>
    <label class="form-label" :class="{ 'visually-hidden': hideLabel }" :for="uid">{{ label }}</label>
    <div class="input-group tb-stepper flex-nowrap" :class="{ 'is-invalid': shown }">
      <button v-press type="button" class="btn btn-icon" :disabled="disabled" :aria-label="t('wh.putWin.less')" :title="t('wh.putWin.less')" @click="model = step(model, -1, props.min)">
        <IconMinus :size="18" />
      </button>
      <input
        :id="uid"
        v-model="model"
        v-digits="whole"
        @digits-refused="refused = true"
        @blur="refused = false"
        :disabled="disabled"
        class="form-control tb-num"
        :class="{ 'is-invalid': shown }"
        :inputmode="whole ? 'numeric' : 'decimal'"
        autocomplete="off"
        :aria-invalid="!!shown || undefined"
        :aria-describedby="shown ? `${uid}-err` : note || hint ? `${uid}-hint` : undefined"
      />
      <!-- B-STOCK-9, -26: the unit right after the number, inside the one row (D-AS-35) -->
      <span class="input-group-text">{{ unitText(unit) }}</span>
      <button v-press type="button" class="btn btn-icon" :disabled="disabled" :aria-label="t('wh.putWin.more')" :title="t('wh.putWin.more')" @click="model = step(model, 1, props.min)">
        <IconPlus :size="18" />
      </button>
    </div>
    <!-- B-FIELD-8: always rendered, so a screen reader hears the refusal when its text comes -->
    <div class="visually-hidden" role="status" aria-live="polite">{{ note }}</div>
    <div v-if="shown" :id="`${uid}-err`" class="invalid-feedback d-block">{{ shown }}</div>
    <div v-else-if="note" :id="`${uid}-hint`" class="form-hint mt-1">{{ note }}</div>
    <div v-else-if="hint" :id="`${uid}-hint`" class="form-hint mt-1">{{ hint }}</div>
  </div>
</template>
