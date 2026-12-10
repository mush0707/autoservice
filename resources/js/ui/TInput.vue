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
    icon?: Component
    id?: string
  }>(),
  { type: 'text' },
)
const model = defineModel<string>({ default: '' })
const uid = props.id ?? useId()
</script>

<template>
  <TField :id="uid" :label="label" :hint="hint" :error="error" :required="required">
    <div :class="{ 'input-icon': icon }">
      <span v-if="icon" class="input-icon-addon"><component :is="icon" :size="18" stroke-width="1.75" /></span>
      <input
        :id="uid"
        v-model="model"
        :type="type"
        class="form-control"
        :class="{ 'is-invalid': error }"
        :placeholder="placeholder"
        :required="required"
        :disabled="disabled"
        :autocomplete="autocomplete"
        :aria-invalid="!!error || undefined"
        :aria-describedby="error ? `${uid}-err` : hint ? `${uid}-hint` : undefined"
      />
    </div>
  </TField>
</template>
