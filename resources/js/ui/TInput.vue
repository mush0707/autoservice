<script setup lang="ts">
import { useId, type Component } from 'vue'
import TField from './TField.vue'

const props = withDefaults(
  defineProps<{
    label?: string
    hint?: string
    error?: string
    type?: string
    placeholder?: string
    required?: boolean
    disabled?: boolean
    autocomplete?: string
    /** The field's name for a screen reader when it is drawn without its label (a table cell, a search). */
    ariaLabel?: string
    /** The phone keyboard to show (`numeric`, `decimal`). */
    inputmode?: 'text' | 'numeric' | 'decimal' | 'email' | 'search' | 'tel'
    icon?: Component
    id?: string
    /** The field a window focuses on open (B-MODAL-6; not on touch — B-FORM-3). */
    autofocus?: boolean
  }>(),
  { type: 'text' },
)
const model = defineModel<string>({ default: '' })
/* `append`: a control at the field's end inside its border (the password's show / hide — AS-003). */
const uid = props.id ?? useId()
</script>

<template>
  <TField :id="uid" :label="label" :hint="hint" :error="error" :required="required">
    <div :class="{ 'input-icon': icon, 'input-group input-group-flat': $slots.append, 'is-invalid': $slots.append && error }">
      <span v-if="icon" class="input-icon-addon"><component :is="icon" :size="18" stroke-width="1.75" /></span>
      <input
        :id="uid"
        v-model="model"
        :autofocus="autofocus || undefined"
        :type="type"
        class="form-control"
        :class="{ 'is-invalid': error }"
        :placeholder="placeholder"
        :required="required"
        :disabled="disabled"
        :autocomplete="autocomplete"
        :inputmode="inputmode"
        :aria-label="!label ? ariaLabel : undefined"
        :aria-invalid="!!error || undefined"
        :aria-describedby="error ? `${uid}-err` : hint ? `${uid}-hint` : undefined"
      />
      <span v-if="$slots.append" class="input-group-text p-0 px-1"><slot name="append" /></span>
    </div>
  </TField>
</template>
