<script setup lang="ts">
import { useId } from 'vue'
import TField from './TField.vue'

export interface SelectOption { value: string; label: string; disabled?: boolean }

const props = defineProps<{
  options: SelectOption[]
  label?: string
  hint?: string
  error?: string
  placeholder?: string
  required?: boolean
  disabled?: boolean
  id?: string
  /** The field's name for a screen reader when it is drawn without its label. */
  ariaLabel?: string
}>()
const model = defineModel<string>({ default: '' })
const uid = props.id ?? useId()
</script>

<template>
  <TField :id="uid" :label="label" :hint="hint" :error="error" :required="required">
    <select
      :id="uid"
      v-model="model"
      class="form-select"
      :class="{ 'is-invalid': error }"
      :required="required"
      :disabled="disabled"
      :aria-label="!label ? ariaLabel : undefined"
      :aria-invalid="!!error || undefined"
    >
      <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
      <option v-for="o in options" :key="o.value" :value="o.value" :disabled="o.disabled">{{ o.label }}</option>
    </select>
  </TField>
</template>
