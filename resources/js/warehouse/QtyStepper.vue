<script setup lang="ts">
/** The quantity stepper (B-STOCK-7, -9, -17 as amended by AS-003): − and + (one press = 1 of any unit, a fraction or a
 *  large number is typed), the field between them, the unit beside it all the time; the error under it (B-STOCK-13). */
import { useId } from 'vue'
import { IconMinus, IconPlus } from '@tabler/icons-vue'
import { vPress } from '@/ui'
import { step } from './logic'
import { useWh } from './useWh'

/* `hideLabel`: inside a table's cell the column names it (the label stays for a screen reader); `disabled`: a remaining
   line not picked (B-REMAIN-5) — AS-009. */
const props = withDefaults(defineProps<{ unit: string; label: string; error?: string; hint?: string; min?: number; hideLabel?: boolean; disabled?: boolean }>(), { min: 1000 })
const model = defineModel<string>({ required: true })
const { t, unit: unitText } = useWh()
const uid = useId()
</script>

<template>
  <div>
    <label class="form-label" :class="{ 'visually-hidden': hideLabel }" :for="uid">{{ label }}</label>
    <div class="input-group tb-stepper" style="width: auto; max-width: 300px" :class="{ 'is-invalid': error }">
      <button v-press type="button" class="btn btn-icon" :disabled="disabled" :aria-label="t('wh.putWin.less')" :title="t('wh.putWin.less')" @click="model = step(model, -1, props.min)">
        <IconMinus :size="18" />
      </button>
      <input
        :id="uid"
        v-model="model"
        :disabled="disabled"
        class="form-control tb-num"
        :class="{ 'is-invalid': error }"
        inputmode="decimal"
        autocomplete="off"
        :aria-invalid="!!error || undefined"
        :aria-describedby="error ? `${uid}-err` : hint ? `${uid}-hint` : undefined"
      />
      <button v-press type="button" class="btn btn-icon" :disabled="disabled" :aria-label="t('wh.putWin.more')" :title="t('wh.putWin.more')" @click="model = step(model, 1, props.min)">
        <IconPlus :size="18" />
      </button>
      <span class="input-group-text">{{ unitText(unit) }}</span>
    </div>
    <div v-if="error" :id="`${uid}-err`" class="invalid-feedback d-block">{{ error }}</div>
    <div v-else-if="hint" :id="`${uid}-hint`" class="form-hint mt-1">{{ hint }}</div>
  </div>
</template>
